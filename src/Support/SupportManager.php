<?php

declare(strict_types=1);

namespace DBCore\Support;

use DBCore\Support\Contexts\AppContext;
use DBCore\Support\Enums\ModuleStatus;

/**
 * Support 模块管理器
 *
 * 作为 Support 模块的统一入口，负责：
 * - 持有当前应用上下文（AppContext）
 * - 管理已注册模块的清单集合（ModuleManifest）
 * - 对外暴露模块查询与状态检索能力
 *
 * SupportManager 通常由 DBCoreServiceProvider 在 register() 阶段
 * 以单例形式绑定到 IoC 容器，供其他模块或宿主应用注入使用。
 *
 * 当前为第一阶段最小骨架，复杂能力随模块开发逐步补充。
 */
class SupportManager
{
    /**
     * 当前应用上下文实例
     */
    protected AppContext $context;

    /**
     * 已注册的模块清单集合
     *
     * 以模块标识符（identifier）为键，ModuleManifest 为值。
     *
     * @var array<string, ModuleManifest>
     */
    protected array $manifests = [];

    /**
     * 构造 SupportManager 实例
     *
     * @param AppContext $context 当前应用上下文，由调用方（ServiceProvider）注入
     */
    public function __construct(AppContext $context)
    {
        $this->context = $context;
    }

    /**
     * 返回当前应用上下文实例
     */
    public function context(): AppContext
    {
        return $this->context;
    }

    /**
     * 注册一个模块清单
     *
     * 若已存在相同标识符的清单，将覆盖旧记录。
     * 注册操作本身不会触发任何生命周期事件，仅做集合写入。
     */
    public function register(ModuleManifest $manifest): void
    {
        $this->manifests[$manifest->identifier()] = $manifest;
    }

    /**
     * 根据标识符获取模块清单
     *
     * 若模块未注册，返回 null。
     */
    public function manifest(string $identifier): ?ModuleManifest
    {
        return $this->manifests[$identifier] ?? null;
    }

    /**
     * 返回所有已注册的模块清单集合
     *
     * @return array<string, ModuleManifest>
     */
    public function allManifests(): array
    {
        return $this->manifests;
    }

    /**
     * 判断指定标识符的模块是否已注册
     */
    public function hasModule(string $identifier): bool
    {
        return isset($this->manifests[$identifier]);
    }

    /**
     * 返回所有处于指定状态的模块清单
     *
     * @return array<string, ModuleManifest>
     */
    public function manifestsByStatus(ModuleStatus $status): array
    {
        // 过滤出与给定状态匹配的模块清单
        return array_filter(
            $this->manifests,
            fn(ModuleManifest $m): bool => $m->status() === $status,
        );
    }

    /**
     * 返回所有当前可用（Active）模块的清单集合
     *
     * @return array<string, ModuleManifest>
     */
    public function availableManifests(): array
    {
        return $this->manifestsByStatus(ModuleStatus::Active);
    }
}
