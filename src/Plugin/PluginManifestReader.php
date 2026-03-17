<?php

declare(strict_types=1);

namespace DBCore\Plugin;

use JsonException;
use Throwable;

/**
 * 插件 Manifest 文件读取器
 *
 * 负责从插件目录中定位、读取并解析 plugin.json 文件，
 * 将原始 JSON 数据转换为标准化的内部结构，供 PluginRegistry 和 PluginManager 使用。
 *
 * 职责边界：
 * - 只负责文件定位、读取和字段解析，不涉及状态管理和数据库操作
 * - 读取失败时返回 null，避免整个扫描流程因单个插件损坏而中断
 * - 对必填字段进行最小校验，非必填字段提供合理默认值
 *
 * 支持的 plugin.json 最小字段集：
 * - name         插件可读名称（必填）
 * - alias        插件唯一别名/标识符（必填）
 * - version      版本号（必填）
 * - description  插件描述（可选）
 * - providers    服务提供者类名数组（可选）
 * - dependencies 依赖的其他插件别名数组（可选）
 */
class PluginManifestReader
{
    /**
     * Manifest 文件标准文件名
     */
    public const MANIFEST_FILE = 'plugin.json';

    /**
     * 必填字段列表，缺失任一字段则拒绝该 manifest
     *
     * @var list<string>
     */
    protected array $requiredFields = ['name', 'alias', 'version'];

    /**
     * 从指定插件目录读取并解析 plugin.json
     *
     * 失败时返回 null，并通过引用参数 $errors 收集具体错误原因，
     * 调用方可自行决定是否记录日志或展示错误信息，不会抛出异常。
     *
     * @param  string       $pluginPath 插件根目录的绝对路径
     * @param  list<string> $errors     可选，通过引用传入，用于收集错误信息
     * @return array<string, mixed>|null 成功返回标准化数组，失败返回 null
     */
    public function read(string $pluginPath, array &$errors = []): ?array
    {
        $manifestFile = rtrim($pluginPath, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . self::MANIFEST_FILE;

        // 先判断目录本身是否有效，避免误导性的"文件不存在"错误信息
        if (! is_dir($pluginPath)) {
            $errors[] = "插件目录不存在或不可访问：{$pluginPath}";

            return null;
        }

        if (! file_exists($manifestFile)) {
            $errors[] = "manifest 文件不存在：{$manifestFile}";

            return null;
        }

        if (! is_readable($manifestFile)) {
            $errors[] = "manifest 文件不可读（请检查文件权限）：{$manifestFile}";

            return null;
        }

        // 读取文件内容，IO 操作失败时捕获并记录
        try {
            $content = file_get_contents($manifestFile);
        } catch (Throwable $e) {
            $errors[] = "读取 manifest 文件失败：{$manifestFile}，原因：{$e->getMessage()}";

            return null;
        }

        if ($content === false || trim($content) === '') {
            $errors[] = "manifest 文件内容为空：{$manifestFile}";

            return null;
        }

        // 使用 JSON_THROW_ON_ERROR 确保解析错误可被精确捕获
        try {
            $data = json_decode($content, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $errors[] = "manifest JSON 解析失败：{$manifestFile}，原因：{$e->getMessage()}";

            return null;
        }

        if (! is_array($data)) {
            $errors[] = "manifest 根节点必须是 JSON 对象：{$manifestFile}";

            return null;
        }

        // 校验必填字段，缺失时拒绝并报告具体字段名
        $missing = $this->validateRequiredFields($data);
        if (! empty($missing)) {
            $errors[] = "manifest 缺少必填字段 [" . implode(', ', $missing) . "]：{$manifestFile}";

            return null;
        }

        return $this->normalize($data, $pluginPath);
    }

    /**
     * 读取 plugin.json 并直接构建 PluginManifest 实例
     *
     * 对 read() 的便捷封装，适用于需要直接获取值对象的场景。
     * 失败时同样返回 null，不抛出异常。
     *
     * @param  string       $pluginPath 插件根目录的绝对路径
     * @param  list<string> $errors     可选，通过引用传入，用于收集错误信息
     * @return PluginManifest|null
     */
    public function readAsManifest(string $pluginPath, array &$errors = []): ?PluginManifest
    {
        $data = $this->read($pluginPath, $errors);

        if ($data === null) {
            return null;
        }

        return PluginManifest::fromArray($data);
    }

    /**
     * 校验必填字段是否存在且非空，返回缺失字段名列表
     *
     * @param  array<string, mixed> $data
     * @return list<string> 缺失或为空的字段名列表，全部满足时返回空数组
     */
    protected function validateRequiredFields(array $data): array
    {
        $missing = [];

        foreach ($this->requiredFields as $field) {
            $value = $data[$field] ?? null;

            // 字段值不能为 null，字符串类型不能为纯空白
            if ($value === null || (is_string($value) && trim($value) === '')) {
                $missing[] = $field;
            }
        }

        return $missing;
    }

    /**
     * 将原始 JSON 数据标准化为内部统一结构
     *
     * 字段映射规则：
     * - alias        → identifier（插件唯一标识符）
     * - providers    → extra.providers（服务提供者列表）
     * - pluginPath   → extra.path（插件根目录，便于后续加载资源）
     * - 其余字段同名透传或提供合理默认值
     *
     * providers / dependencies 仅保留字符串类型元素，过滤掉格式异常的值。
     *
     * @param  array<string, mixed> $data       原始解析数据
     * @param  string               $pluginPath 插件根目录绝对路径
     * @return array<string, mixed>
     */
    protected function normalize(array $data, string $pluginPath): array
    {
        // 过滤 providers / dependencies，确保只有合法的字符串类名或别名进入注册流程
        $providers    = $this->filterStringArray($data['providers'] ?? []);
        $dependencies = $this->filterStringArray($data['dependencies'] ?? []);

        return [
            'identifier'   => trim((string) ($data['alias'] ?? '')),
            'name'         => trim((string) ($data['name'] ?? '')),
            'version'      => trim((string) ($data['version'] ?? '0.0.0')),
            'description'  => trim((string) ($data['description'] ?? '')),
            'author'       => trim((string) ($data['author'] ?? '')),
            'entry_class'  => trim((string) ($data['entry_class'] ?? '')),
            'dependencies' => $dependencies,
            'extra'        => [
                'providers' => $providers,
                'path'      => $pluginPath,
            ],
        ];
    }

    /**
     * 从混合类型数组中过滤出非空字符串元素，并重置索引
     *
     * @param  mixed $value
     * @return list<string>
     */
    protected function filterStringArray(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(
            array_filter(
                $value,
                static fn(mixed $item): bool => is_string($item) && trim($item) !== '',
            )
        );
    }
}
