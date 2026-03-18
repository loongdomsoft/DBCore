<?php

declare(strict_types=1);

namespace DBCore\Plugin\Managers;

use DBCore\Plugin\Contracts\PluginManagerInterface;
use DBCore\Plugin\Contracts\PluginRepositoryInterface;
use DBCore\Plugin\Data\PluginState;
use DBCore\Plugin\Enums\PluginStatus;
use DBCore\Plugin\Events\PluginDisabled;
use DBCore\Plugin\Events\PluginDisabling;
use DBCore\Plugin\Events\PluginEnabled;
use DBCore\Plugin\Events\PluginEnabling;
use DBCore\Plugin\Events\PluginInstalled;
use DBCore\Plugin\Events\PluginInstalling;
use DBCore\Plugin\Events\PluginUninstalled;
use DBCore\Plugin\Events\PluginUninstalling;
use DBCore\Plugin\PluginManifest;
use DBCore\Plugin\PluginRegistry;
use DBCore\Support\Results\OperationResult;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * 插件生命周期管理器
 *
 * 作为插件生命周期的统一入口，负责协调：
 * - 已发现插件的查询（委托 PluginRegistry）
 * - 插件状态的持久化读写（委托 PluginRepositoryInterface）
 * - 生命周期动作的执行（install / enable / disable / uninstall）
 * - 生命周期前后事件的派发（委托 Laravel Event Dispatcher）
 * - 依赖检查（最小实现：检查依赖是否已安装）
 *
 * 设计原则：
 * - 所有生命周期动作幂等，重复调用安全
 * - 所有动作返回 OperationResult，不通过异常传递业务失败
 * - Manager 不直接操作数据库，也不包含 UI / 审计逻辑
 *
 * 与现有 PluginManager（src/Plugin/PluginManager.php）的关系：
 * - 现有 PluginManager 负责文件系统扫描与内存注册表管理
 * - 本类（Managers/PluginManager）负责生命周期持久化管理
 * - 两者协作：本类通过注入的 PluginRegistry 获取发现结果
 */
class PluginManager implements PluginManagerInterface
{
    /**
     * 构造插件生命周期管理器
     *
     * @param PluginRegistry              $registry   内存注册表，提供已发现插件的 Manifest 集合
     * @param PluginRepositoryInterface   $repository 状态持久化仓储
     * @param Dispatcher|null             $dispatcher Laravel 事件调度器（可选，便于单元测试时跳过）
     */
    public function __construct(
        protected readonly PluginRegistry            $registry,
        protected readonly PluginRepositoryInterface $repository,
        protected readonly ?Dispatcher               $dispatcher = null,
    ) {}

    /**
     * 返回所有已发现插件的 Manifest 集合
     *
     * @return array<string, PluginManifest>
     */
    public function all(): array
    {
        // 将注册表的原始数组集合转换为 PluginManifest 对象集合
        $results = [];

        foreach ($this->registry->all() as $identifier => $data) {
            $results[$identifier] = is_array($data)
                ? PluginManifest::fromArray($data)
                : $data;
        }

        return $results;
    }

    /**
     * 根据标识符获取插件 Manifest
     */
    public function find(string $plugin): ?PluginManifest
    {
        $data = $this->registry->find($plugin);

        if ($data === null) {
            return null;
        }

        return is_array($data) ? PluginManifest::fromArray($data) : $data;
    }

    /**
     * 根据标识符获取插件当前持久化状态
     */
    public function getState(string $plugin): ?PluginState
    {
        return $this->repository->find($plugin);
    }

    /**
     * 判断插件是否已安装（含启用、禁用状态）
     */
    public function isInstalled(string $plugin): bool
    {
        return $this->repository->find($plugin)?->isInstalled() ?? false;
    }

    /**
     * 判断插件是否处于已启用状态
     */
    public function isEnabled(string $plugin): bool
    {
        return $this->repository->find($plugin)?->isEnabled() ?? false;
    }

    /**
     * 安装指定插件
     *
     * 流程：
     * 1. 检查插件是否已被发现（未发现返回 failure）
     * 2. 幂等检查：已安装则返回 skipped
     * 3. 依赖检查
     * 4. 派发 PluginInstalling 事件
     * 5. 写入 Installed 状态
     * 6. 派发 PluginInstalled 事件
     *
     * @param  array<string, mixed> $payload 可选安装参数
     */
    public function install(string $plugin, array $payload = []): OperationResult
    {
        $manifest = $this->find($plugin);

        // 插件未被文件系统发现时，无法执行安装
        if ($manifest === null) {
            return OperationResult::failure("插件 [{$plugin}] 未在发现列表中，无法安装。");
        }

        $state = $this->repository->find($plugin);

        // 幂等：已安装则跳过
        if ($state?->isInstalled()) {
            return OperationResult::skipped("插件 [{$plugin}] 已安装，跳过重复安装。");
        }

        // 检查依赖
        $depResult = $this->checkDependencies($plugin);
        if (! $depResult->isSuccess()) {
            return $depResult;
        }

        // 派发安装前事件，供监听方执行前置校验
        $this->dispatch(new PluginInstalling($manifest, $state, $payload));

        // 构建初始安装状态并持久化
        $newState = new PluginState(
            name:        $plugin,
            status:      PluginStatus::Installed,
            version:     $manifest->version,
            installedAt: now()->toIso8601String(),
        );
        $savedState = $this->repository->save($newState);

        // 派发安装后事件
        $this->dispatch(new PluginInstalled($manifest, $savedState, $payload));

        return OperationResult::success("插件 [{$plugin}] 安装成功。", $savedState->toArray());
    }

    /**
     * 启用指定插件
     *
     * 流程：
     * 1. 检查插件是否已被发现
     * 2. 前置条件：必须已安装
     * 3. 幂等检查：已启用则返回 skipped
     * 4. 依赖检查
     * 5. 派发 PluginEnabling 事件
     * 6. 更新为 Enabled 状态
     * 7. 派发 PluginEnabled 事件
     *
     * @param  array<string, mixed> $payload 可选启用参数
     */
    public function enable(string $plugin, array $payload = []): OperationResult
    {
        $manifest = $this->find($plugin);

        if ($manifest === null) {
            return OperationResult::failure("插件 [{$plugin}] 未在发现列表中，无法启用。");
        }

        $state = $this->repository->find($plugin);

        // 未安装则不可启用
        if ($state === null || ! $state->isInstalled()) {
            return OperationResult::failure("插件 [{$plugin}] 尚未安装，请先安装后再启用。");
        }

        // 幂等：已启用则跳过
        if ($state->isEnabled()) {
            return OperationResult::skipped("插件 [{$plugin}] 已启用，跳过重复操作。");
        }

        // 检查依赖
        $depResult = $this->checkDependencies($plugin);
        if (! $depResult->isSuccess()) {
            return $depResult;
        }

        $this->dispatch(new PluginEnabling($manifest, $state, $payload));

        $newState = $state->withStatus(PluginStatus::Enabled);
        // 记录本次启用时间
        $newState = new PluginState(
            name:        $plugin,
            status:      PluginStatus::Enabled,
            version:     $state->getVersion(),
            installedAt: $state->getInstalledAt(),
            enabledAt:   now()->toIso8601String(),
            extra:       $state->getExtra(),
        );
        $savedState = $this->repository->save($newState);

        $this->dispatch(new PluginEnabled($manifest, $savedState, $payload));

        return OperationResult::success("插件 [{$plugin}] 已启用。", $savedState->toArray());
    }

    /**
     * 禁用指定插件
     *
     * 流程：
     * 1. 检查插件是否已被发现
     * 2. 幂等检查：未启用则返回 skipped
     * 3. 派发 PluginDisabling 事件
     * 4. 更新为 Disabled 状态
     * 5. 派发 PluginDisabled 事件
     *
     * @param  array<string, mixed> $payload 可选禁用参数
     */
    public function disable(string $plugin, array $payload = []): OperationResult
    {
        $manifest = $this->find($plugin);

        if ($manifest === null) {
            return OperationResult::failure("插件 [{$plugin}] 未在发现列表中，无法禁用。");
        }

        $state = $this->repository->find($plugin);

        // 幂等：未启用则跳过（包含未安装、已禁用等情况）
        if ($state === null || ! $state->isEnabled()) {
            return OperationResult::skipped("插件 [{$plugin}] 未处于启用状态，跳过禁用操作。");
        }

        $this->dispatch(new PluginDisabling($manifest, $state, $payload));

        $savedState = $this->repository->save($state->withStatus(PluginStatus::Disabled));

        $this->dispatch(new PluginDisabled($manifest, $savedState, $payload));

        return OperationResult::success("插件 [{$plugin}] 已禁用。", $savedState->toArray());
    }

    /**
     * 卸载指定插件
     *
     * 流程：
     * 1. 检查插件是否已被发现
     * 2. 幂等检查：未安装则返回 skipped
     * 3. 安全检查：启用状态下阻止卸载，需先禁用
     * 4. 派发 PluginUninstalling 事件
     * 5. 删除持久化状态
     * 6. 派发 PluginUninstalled 事件
     *
     * @param  array<string, mixed> $payload 可选卸载参数
     */
    public function uninstall(string $plugin, array $payload = []): OperationResult
    {
        $manifest = $this->find($plugin);

        if ($manifest === null) {
            return OperationResult::failure("插件 [{$plugin}] 未在发现列表中，无法卸载。");
        }

        $state = $this->repository->find($plugin);

        // 幂等：未安装则跳过
        if ($state === null || ! $state->isInstalled()) {
            return OperationResult::skipped("插件 [{$plugin}] 未安装，跳过卸载操作。");
        }

        // 启用状态下禁止直接卸载，必须先禁用，防止运行中插件被破坏性删除
        if ($state->isEnabled()) {
            return OperationResult::failure("插件 [{$plugin}] 当前处于启用状态，请先禁用后再卸载。");
        }

        $this->dispatch(new PluginUninstalling($manifest, $state, $payload));

        $this->repository->delete($plugin);

        $this->dispatch(new PluginUninstalled($manifest, $payload));

        return OperationResult::success("插件 [{$plugin}] 已卸载。");
    }

    /**
     * 检查指定插件的依赖是否满足
     *
     * 检查策略（最小实现）：
     * 声明的每个依赖插件必须在已发现列表中存在，且已安装（含启用/禁用状态）。
     *
     * 不满足时返回 failure，message 包含所有缺失依赖的标识符列表。
     */
    public function checkDependencies(string $plugin): OperationResult
    {
        $manifest = $this->find($plugin);

        if ($manifest === null) {
            return OperationResult::failure("插件 [{$plugin}] 未在发现列表中，无法检查依赖。");
        }

        $missing = [];

        foreach ($manifest->dependencies as $dep) {
            // 依赖必须被发现，且已安装
            if ($this->find($dep) === null || ! $this->isInstalled($dep)) {
                $missing[] = $dep;
            }
        }

        if (! empty($missing)) {
            return OperationResult::failure(
                "插件 [{$plugin}] 存在未满足的依赖：" . implode(', ', $missing),
                ['missing' => $missing],
            );
        }

        return OperationResult::success("插件 [{$plugin}] 依赖检查通过。");
    }

    /**
     * 派发事件（Event Dispatcher 不存在时静默跳过）
     */
    protected function dispatch(object $event): void
    {
        $this->dispatcher?->dispatch($event);
    }
}
