<?php

declare(strict_types=1);

namespace DBCore\Plugin;

use DBCore\Contracts\PluginInterface;
use DBCore\Plugin\Enums\PluginLifecycleAction;
use DBCore\Plugin\Enums\PluginStatus;
use DBCore\Plugin\Exceptions\InvalidPluginException;
use DBCore\Plugin\Exceptions\PluginNotFoundException;

/**
 * 插件模块管理器
 *
 * 作为 Plugin 模块对外的统一入口，协调 PluginRegistry、PluginLifecycle
 * 与插件入口实例之间的交互，提供以下能力：
 *
 * - 插件注册与发现：register()、discover()（后续实现）
 * - 生命周期执行：bootAll()、enable()、disable()、uninstall()
 * - 插件查询：find()、all()、enabled()
 *
 * PluginManager 通常由 DBCoreServiceProvider 以单例形式绑定到 IoC 容器。
 * 其他模块通过依赖注入获取实例，不应直接 new PluginManager()。
 *
 * 扩展点说明：
 * - 插件入口实例的创建应通过 IoC 容器解析，以支持依赖注入
 * - 持久化状态同步（写入 core_plugins 表）将在后续阶段扩展
 * - 依赖解析与拓扑排序将在依赖管理阶段补充
 *
 * 当前为第一阶段最小骨架，复杂协调逻辑随后续迭代补充。
 */
class PluginManager
{
    /**
     * 插件注册表，维护内存中所有已知插件的清单
     */
    protected PluginRegistry $registry;

    /**
     * 插件生命周期管理器，负责状态校验与生命周期方法执行
     */
    protected PluginLifecycle $lifecycle;

    /**
     * 插件入口实例缓存
     *
     * 键为插件 identifier，值为已实例化的 PluginInterface 实现。
     * 避免同一请求内重复实例化同一插件。
     *
     * @var array<string, PluginInterface>
     */
    protected array $instances = [];

    /**
     * 构造插件管理器实例
     *
     * @param PluginRegistry  $registry  插件注册表，由 ServiceProvider 注入
     * @param PluginLifecycle $lifecycle 生命周期管理器，由 ServiceProvider 注入
     */
    public function __construct(PluginRegistry $registry, PluginLifecycle $lifecycle)
    {
        $this->registry  = $registry;
        $this->lifecycle = $lifecycle;
    }

    /**
     * 向注册表中注册一个插件清单
     *
     * 此方法只做内存注册，不触发任何生命周期动作，也不写入数据库。
     * 通常在应用引导阶段由 ServiceProvider 批量调用。
     *
     * @param  PluginManifest $manifest 待注册的插件清单
     * @throws \DBCore\Plugin\Exceptions\InvalidPluginException       清单字段不合规时
     * @throws \DBCore\Plugin\Exceptions\PluginAlreadyExistsException 已存在时
     */
    public function register(PluginManifest $manifest): void
    {
        $this->registry->register($manifest);
    }

    /**
     * 对所有已启用插件执行 boot 生命周期动作
     *
     * 遍历注册表中处于 Enabled 状态的插件，依次调用其 boot() 方法。
     * 此方法应在 DBCoreServiceProvider::boot() 阶段调用一次。
     * 若某个插件 boot() 抛出异常，当前阶段不做捕获，由框架统一处理。
     */
    public function bootAll(): void
    {
        foreach ($this->registry->enabled() as $manifest) {
            $instance = $this->resolveInstance($manifest);
            // 执行插件 boot 生命周期，注册路由、菜单、权限等扩展点
            $this->lifecycle->executeBoot($instance);
        }
    }

    /**
     * 启用指定插件
     *
     * 校验当前状态是否允许 Enable 动作，通过后将插件状态更新为 Enabled。
     * 当前阶段只做内存状态变更，持久化写入将在后续扩展中实现。
     *
     * @param  string $identifier 插件标识符
     * @throws PluginNotFoundException 插件未注册时
     * @throws \DBCore\Plugin\Exceptions\InvalidPluginException 状态流转非法时
     */
    public function enable(string $identifier): void
    {
        $manifest = $this->registry->get($identifier);

        // 校验当前状态是否允许执行 Enable 动作
        if (! $this->lifecycle->canTransition($manifest->status, PluginLifecycleAction::Enable)) {
            throw new InvalidPluginException(
                $identifier,
                "当前状态 [{$manifest->status->label()}] 不允许执行启用操作。",
            );
        }

        // 派生新状态的清单并覆盖写入注册表
        $this->registry->put($manifest->withStatus(PluginStatus::Enabled));
    }

    /**
     * 禁用指定插件
     *
     * 校验当前状态是否允许 Disable 动作，通过后将插件状态更新为 Disabled。
     * 禁用操作保留插件安装数据，下次启用时无需重新安装。
     *
     * @param  string $identifier 插件标识符
     * @throws PluginNotFoundException 插件未注册时
     * @throws \DBCore\Plugin\Exceptions\InvalidPluginException 状态流转非法时
     */
    public function disable(string $identifier): void
    {
        $manifest = $this->registry->get($identifier);

        if (! $this->lifecycle->canTransition($manifest->status, PluginLifecycleAction::Disable)) {
            throw new InvalidPluginException(
                $identifier,
                "当前状态 [{$manifest->status->label()}] 不允许执行禁用操作。",
            );
        }

        $this->registry->put($manifest->withStatus(PluginStatus::Disabled));
    }

    /**
     * 卸载指定插件（破坏性操作）
     *
     * 校验当前状态是否允许 Uninstall 动作，通过后将插件状态更新为 Uninstalled，
     * 并从注册表中移除该插件记录。
     *
     * 注意：卸载是不可逆操作，调用方应在上层做二次确认。
     * 数据清理（Migration 回滚、配置删除）将在后续阶段扩展实现。
     *
     * @param  string $identifier 插件标识符
     * @throws PluginNotFoundException 插件未注册时
     * @throws \DBCore\Plugin\Exceptions\InvalidPluginException 状态流转非法时
     */
    public function uninstall(string $identifier): void
    {
        $manifest = $this->registry->get($identifier);

        if (! $this->lifecycle->canTransition($manifest->status, PluginLifecycleAction::Uninstall)) {
            throw new InvalidPluginException(
                $identifier,
                "当前状态 [{$manifest->status->label()}] 不允许执行卸载操作。",
            );
        }

        // 从注册表中移除，释放内存中的插件记录
        $this->registry->unregister($identifier);

        // 同时清除实例缓存
        unset($this->instances[$identifier]);
    }

    /**
     * 根据标识符获取插件清单，不存在返回 null
     */
    public function find(string $identifier): ?PluginManifest
    {
        return $this->registry->find($identifier);
    }

    /**
     * 判断指定插件是否已注册
     */
    public function has(string $identifier): bool
    {
        return $this->registry->has($identifier);
    }

    /**
     * 返回所有已注册的插件清单集合
     *
     * @return array<string, PluginManifest>
     */
    public function all(): array
    {
        return $this->registry->all();
    }

    /**
     * 返回所有已启用插件的清单集合
     *
     * @return array<string, PluginManifest>
     */
    public function enabled(): array
    {
        return $this->registry->enabled();
    }

    /**
     * 返回底层注册表实例
     *
     * 暴露此方法供需要直接操作注册表的场景使用（如测试辅助）。
     */
    public function registry(): PluginRegistry
    {
        return $this->registry;
    }

    /**
     * 解析（或从缓存获取）插件入口实例
     *
     * 当前阶段使用 new $entryClass() 直接实例化，
     * 后续应改为通过 Laravel IoC 容器 make() 以支持依赖注入。
     *
     * @param  PluginManifest $manifest 插件清单
     * @return PluginInterface
     * @throws InvalidPluginException 入口类不存在或未实现 PluginInterface 时
     */
    protected function resolveInstance(PluginManifest $manifest): PluginInterface
    {
        $identifier = $manifest->identifier;

        // 命中实例缓存，直接返回
        if (isset($this->instances[$identifier])) {
            return $this->instances[$identifier];
        }

        $class = $manifest->entryClass;

        // 校验入口类是否存在
        if (! class_exists($class)) {
            throw new InvalidPluginException($identifier, "入口类 [{$class}] 不存在。");
        }

        $instance = new $class();

        // 校验入口类是否正确实现了 PluginInterface 契约
        if (! ($instance instanceof PluginInterface)) {
            throw new InvalidPluginException(
                $identifier,
                "入口类 [{$class}] 未实现 PluginInterface。",
            );
        }

        // 写入实例缓存
        $this->instances[$identifier] = $instance;

        return $instance;
    }
}
