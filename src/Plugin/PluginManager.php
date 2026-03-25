<?php

declare(strict_types=1);

namespace DBCore\Plugin;

use InvalidArgumentException;

/**
 * 插件模块统一对外入口
 *
 * 协调 PluginManifestReader 与 PluginRegistry，提供插件目录扫描、
 * 元信息查询以及启用/禁用状态管理等最小生命周期能力。
 *
 * 职责边界：
 * - 扫描：读取配置中声明的路径，解析各插件的 plugin.json 并写入注册表
 * - 查询：代理 PluginRegistry 的 all() / find() 等读操作
 * - 状态：在内存中维护已启用插件的 alias 集合
 *
 * 持久化说明：
 * Manager 本身不负责持久化启用状态。
 * 宿主 ServiceProvider 应在引导阶段调用 bootEnabled() 将已持久化的状态
 * 注入 Manager，并在 enable() / disable() 回调中自行决定持久化方式，
 * 避免 Manager 与特定存储方案（数据库、JSON 文件等）耦合。
 *
 * 典型引导流程：
 * ServiceProvider::boot()
 *   -> PluginManager::scan()          // 扫描文件系统，填充注册表
 *   -> PluginManager::bootEnabled()   // 注入持久化的已启用列表
 */
class PluginManager
{
    /**
     * Manifest 文件读取器
     */
    protected PluginManifestReader $reader;

    /**
     * 插件元信息注册表（内存级）
     */
    protected PluginRegistry $registry;

    /**
     * 已启用插件 alias 集合（内存级）
     *
     * @var array<string, true>
     */
    protected array $enabled = [];

    /**
     * 最近一次 scan() 收集的错误信息
     *
     * 键为插件目录路径，值为错误列表。
     *
     * @var array<string, list<string>>
     */
    protected array $scanErrors = [];

    /**
     * 构造插件管理器
     *
     * @param PluginManifestReader $reader   Manifest 读取器，由 ServiceProvider 注入
     * @param PluginRegistry       $registry 插件注册表，由 ServiceProvider 注入
     */
    public function __construct(PluginManifestReader $reader, PluginRegistry $registry)
    {
        $this->reader   = $reader;
        $this->registry = $registry;
    }

    /**
     * 扫描配置中声明的插件目录，将解析成功的插件写入注册表
     *
     * 从 config('dbcore.plugin.scan_paths') 读取路径列表，
     * 相对路径会自动拼接 base_path() 解析为绝对路径。
     * 单个插件解析失败不会中断整体流程，错误记录在 scanErrors() 中。
     *
     * @return list<array<string, mixed>> 本次扫描成功写入注册表的插件元信息列表
     */
    public function scan(): array
    {
        $this->scanErrors = [];

        // 读取配置中的扫描路径，默认为 'plugins' 相对路径
        $scanPaths = config('dbcore.plugin.scan_paths', ['plugins']);

        $discovered = [];

        foreach ((array) $scanPaths as $path) {
            // 相对路径拼接 base_path() 转为绝对路径
            $absPath = $this->resolvePath((string) $path);

            if (! is_dir($absPath)) {
                // 目录不存在时跳过，不视为错误（首次安装时插件目录可能为空）
                continue;
            }

            // 遍历扫描目录下的一级子目录，每个子目录视为一个独立插件
            $subdirs = $this->listSubdirectories($absPath);

            foreach ($subdirs as $pluginDir) {
                $errors = [];
                $data   = $this->reader->read($pluginDir, $errors);

                if ($data === null) {
                    // 读取失败，记录错误但继续扫描下一个插件
                    $this->scanErrors[$pluginDir] = $errors;
                    continue;
                }

                $this->registry->add($data);
                $discovered[] = $data;
            }
        }

        return $discovered;
    }

    /**
     * 返回所有已注册插件的元信息集合
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->registry->all();
    }

    /**
     * 根据 alias 查找插件元信息，不存在时返回 null
     *
     * @param  string $alias 插件别名（plugin.json 中的 alias 字段）
     * @return array<string, mixed>|null
     */
    public function find(string $alias): ?array
    {
        return $this->registry->find($alias);
    }

    /**
     * 启用指定插件
     *
     * 将 alias 加入内存启用集合。
     * 调用前请确保已通过 scan() 将插件写入注册表，否则将抛出异常。
     * 持久化由宿主层负责（在回调或事件监听中写入对应存储）。
     *
     * @param  string $alias 插件别名
     * @throws InvalidArgumentException 插件未注册时
     */
    public function enable(string $alias): void
    {
        // 拒绝对未注册插件执行状态变更，防止产生孤立的启用记录
        $this->guardRegistered($alias);

        $this->enabled[$alias] = true;
    }

    /**
     * 禁用指定插件
     *
     * 将 alias 从内存启用集合中移除。
     * 持久化由宿主层负责。
     *
     * @param  string $alias 插件别名
     * @throws InvalidArgumentException 插件未注册时
     */
    public function disable(string $alias): void
    {
        $this->guardRegistered($alias);

        unset($this->enabled[$alias]);
    }

    /**
     * 判断指定插件是否处于启用状态
     *
     * @param string $alias 插件别名
     */
    public function isEnabled(string $alias): bool
    {
        return isset($this->enabled[$alias]);
    }

    /**
     * 批量初始化已启用插件集合
     *
     * 供宿主 ServiceProvider 在引导阶段注入从外部存储（数据库、JSON 等）
     * 读取的已启用列表，完成内存状态与持久化状态的同步。
     * 调用此方法将完全覆盖当前内存中的启用集合。
     *
     * @param list<string> $aliases 已启用插件的 alias 列表
     */
    public function bootEnabled(array $aliases): void
    {
        $this->enabled = [];

        foreach ($aliases as $alias) {
            $alias = trim((string) $alias);

            if ($alias !== '') {
                $this->enabled[$alias] = true;
            }
        }
    }

    /**
     * 返回所有当前处于启用状态的插件别名列表
     *
     * @return list<string>
     */
    public function enabledAliases(): array
    {
        return array_keys($this->enabled);
    }

    /**
     * 返回最近一次 scan() 过程中产生的错误信息
     *
     * key   扫描路径（插件子目录绝对路径）
     * value 对应的错误信息列表（由 PluginManifestReader 收集）
     *
     * @return array<string, list<string>>
     */
    public function scanErrors(): array
    {
        return $this->scanErrors;
    }

    /**
     * 格式化扫描错误信息，提供可读性更好的输出
     *
     * 将原始的错误数据结构转化为易于阅读的文本行数组，
     * 包含插件位置、错误类型、关键信息等。
     *
     * 输出示例：
     * [
     *     '插件: /path/to/plugin-a',
     *     '  ✗ plugin.json 文件不存在',
     *     '插件: /path/to/plugin-b',
     *     '  ✗ JSON 解析失败: Syntax error',
     * ]
     *
     * @return list<string> 格式化后的错误行列表，无错误时返回空数组
     */
    public function formatScanErrors(): array
    {
        if (empty($this->scanErrors)) {
            return [];
        }

        $lines = [];

        foreach ($this->scanErrors as $pluginPath => $errors) {
            // 提取插件目录名称（取路径最后一段）
            $pluginName = basename($pluginPath);
            $lines[] = "<fg=white>插件: {$pluginName}</> <fg=gray>({$pluginPath})</>";

            foreach ($errors as $error) {
                // 分类显示错误类型
                $errorType = $this->classifyError($error);
                $lines[] = "  <fg=red>✗</> [{$errorType}] {$error}";
            }
        }

        return $lines;
    }

    /**
     * 获取简洁的错误摘要
     *
     * 返回一行式摘要信息，适用于日志记录或简单提示。
     *
     * @return string 错误摘要，无错误时返回空字符串
     */
    public function scanErrorsSummary(): string
    {
        $count = count($this->scanErrors);

        if ($count === 0) {
            return '';
        }

        $pluginNames = array_map(
            fn($path) => basename($path),
            array_keys($this->scanErrors)
        );

        return sprintf(
            '插件扫描发现 %d 个错误: %s',
            $count,
            implode(', ', $pluginNames)
        );
    }

    /**
     * 分类错误类型
     *
     * 根据错误信息内容识别错误类型，提供更清晰的分类标签。
     */
    protected function classifyError(string $error): string
    {
        $lowerError = strtolower($error);

        if (str_contains($lowerError, 'not exist') || str_contains($lowerError, '不存在')) {
            return '文件缺失';
        }

        if (str_contains($lowerError, 'json') || str_contains($lowerError, 'parse') || str_contains($lowerError, 'syntax')) {
            return 'JSON 解析';
        }

        if (str_contains($lowerError, 'required') || str_contains($lowerError, '必填')) {
            return '必填字段';
        }

        if (str_contains($lowerError, 'invalid') || str_contains($lowerError, '无效')) {
            return '格式错误';
        }

        if (str_contains($lowerError, 'permission') || str_contains($lowerError, '权限')) {
            return '权限问题';
        }

        return '扫描错误';
    }

    /**
     * 返回底层注册表实例
     *
     * 仅用于测试辅助或需要直接操作注册表的特殊场景。
     */
    public function registry(): PluginRegistry
    {
        return $this->registry;
    }

    /**
     * 将配置路径解析为绝对路径
     *
     * 已是绝对路径的字符串直接返回；相对路径拼接 base_path() 处理。
     */
    protected function resolvePath(string $path): string
    {
        // 判断是否为绝对路径（Unix / Windows 两种格式）
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) {
            return $path;
        }

        return base_path($path);
    }

    /**
     * 列出指定目录下的一级子目录绝对路径列表
     *
     * 隐藏目录（以 . 开头）将被过滤。
     *
     * @param  string $dir 父目录绝对路径
     * @return list<string>
     */
    protected function listSubdirectories(string $dir): array
    {
        $result  = [];
        $entries = scandir($dir);

        if ($entries === false) {
            return $result;
        }

        foreach ($entries as $entry) {
            // 跳过 . / .. 及隐藏目录
            if (str_starts_with($entry, '.')) {
                continue;
            }

            $fullPath = $dir . DIRECTORY_SEPARATOR . $entry;

            if (is_dir($fullPath)) {
                $result[] = $fullPath;
            }
        }

        return $result;
    }

    /**
     * 断言插件已在注册表中存在，否则抛出异常
     *
     * @throws InvalidArgumentException
     */
    protected function guardRegistered(string $alias): void
    {
        if (! $this->registry->has($alias)) {
            throw new InvalidArgumentException(
                "插件 [{$alias}] 未注册，请先执行 scan() 或手动 add() 后再变更状态。"
            );
        }
    }
}
