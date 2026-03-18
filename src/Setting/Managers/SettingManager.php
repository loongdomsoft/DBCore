<?php

declare(strict_types=1);

namespace DBCore\Setting\Managers;

use DBCore\Setting\Casters\BooleanSettingCaster;
use DBCore\Setting\Casters\IntegerSettingCaster;
use DBCore\Setting\Casters\StringSettingCaster;
use DBCore\Setting\Contracts\SettingCasterInterface;
use DBCore\Setting\Contracts\SettingDefinitionProviderInterface;
use DBCore\Setting\Contracts\SettingManagerInterface;
use DBCore\Setting\Contracts\SettingRepositoryInterface;
use DBCore\Setting\Contracts\SettingScopeResolverInterface;
use DBCore\Setting\Data\SettingDefinition;
use DBCore\Setting\Data\SettingGroup;
use DBCore\Setting\Exceptions\SettingDefinitionException;
use DBCore\Support\Results\OperationResult;

/**
 * 平台设置定义系统管理器
 *
 * 作为 Setting 模块的统一入口，整合以下能力：
 * - 设置定义注册（通过 SettingDefinitionProviderInterface）
 * - 按 key 和 group 检索 definition
 * - 带作用域隔离的读 / 写 / 删
 * - 读取时自动回退默认值
 * - 读取时自动按 type 进行类型转换
 * - 写入 / 删除后执行最小缓存失效
 *
 * 与旧版 DBCore\Setting\SettingManager 的区别：
 * - 新版感知 SettingDefinition，读写操作均基于已注册定义
 * - 支持 scope 参数，实现 system / app / plugin 级作用域隔离
 * - 依赖 DBCore\Setting\Contracts\SettingRepositoryInterface（作用域感知版）
 * - 旧版 SettingManager 保持不变，供存量代码过渡使用
 *
 * 内部 definitions/groups 聚合由 Manager 自身维护（SettingRegistry 暂不单独提取）。
 *
 * 依赖注入说明：
 * - $repository：作用域感知的设置存储实现
 * - $scopeResolver：作用域规范化器（可选，若不注入则使用内置最小规范化）
 * - $casters：额外的 Caster 实现，以 type 字符串为键，可覆盖内置 caster
 */
class SettingManager implements SettingManagerInterface
{
    /**
     * 已注册的设置定义提供者列表
     *
     * @var SettingDefinitionProviderInterface[]
     */
    protected array $providers = [];

    /**
     * 已注册的设置项定义，以 key 为索引
     *
     * @var array<string, SettingDefinition>
     */
    protected array $definitions = [];

    /**
     * 已注册的设置分组，以 code 为索引
     *
     * @var array<string, SettingGroup>
     */
    protected array $groups = [];

    /**
     * 类型转换器映射，以 type 字符串为键
     *
     * @var array<string, SettingCasterInterface>
     */
    protected array $casters = [];

    /**
     * 构造平台设置管理器
     *
     * @param SettingRepositoryInterface       $repository    作用域感知的设置存储实现
     * @param SettingScopeResolverInterface|null $scopeResolver 作用域规范化器（可选）
     * @param array<string, SettingCasterInterface> $casters   额外 caster，以 type 字符串为键
     */
    public function __construct(
        protected readonly SettingRepositoryInterface $repository,
        protected readonly ?SettingScopeResolverInterface $scopeResolver = null,
        array $casters = [],
    ) {
        // 注册内置 caster，调用方传入的 caster 可覆盖内置实现
        $this->casters = array_merge(
            [
                'string'  => new StringSettingCaster(),
                'integer' => new IntegerSettingCaster(),
                'boolean' => new BooleanSettingCaster(),
            ],
            $casters,
        );
    }

    /**
     * 注册设置定义提供者
     *
     * 聚合 provider 提供的 groups 与 definitions 到内部注册表。
     * 若 definition key 已存在，抛出 SettingDefinitionException 防止静默覆盖。
     *
     * @throws SettingDefinitionException key 重复时抛出
     */
    public function registerProvider(SettingDefinitionProviderInterface $provider): void
    {
        // 记录 provider 引用，便于后续调试与内省
        $this->providers[] = $provider;

        // 先聚合分组（分组 code 重复时后注册覆盖，分组本身无状态冲突风险）
        foreach ($provider->getGroups() as $group) {
            $this->groups[$group->getCode()] = $group;
        }

        // 聚合 definition，key 重复则直接抛出异常，避免静默覆盖导致行为不可预期
        foreach ($provider->getDefinitions() as $definition) {
            $key = $definition->getKey();

            if (isset($this->definitions[$key])) {
                throw SettingDefinitionException::duplicateKey($key);
            }

            $this->definitions[$key] = $definition;
        }
    }

    /**
     * 返回已注册的设置项定义列表
     *
     * 传入 $group 时只返回对应分组的 definition，不传返回全部。
     *
     * @param  string|null          $group 分组 code（可选）
     * @return SettingDefinition[]
     */
    public function getDefinitions(?string $group = null): array
    {
        if ($group === null) {
            return array_values($this->definitions);
        }

        // 按分组 code 过滤
        return array_values(
            array_filter(
                $this->definitions,
                fn (SettingDefinition $def) => $def->getGroup() === $group,
            )
        );
    }

    /**
     * 根据键名返回单个设置项定义，不存在返回 null
     */
    public function getDefinition(string $key): ?SettingDefinition
    {
        return $this->definitions[$key] ?? null;
    }

    /**
     * 读取指定键的设置值
     *
     * 回退优先级（从高到低）：
     * 1. Repository 中已存储的值
     * 2. SettingDefinition 定义的默认值
     * 3. 调用方传入的 $default
     *
     * 最终值经 Caster 按 definition.type 转换后返回。
     * definition 不存在时直接返回 $default，不抛出异常。
     *
     * @param  string              $key     设置键名
     * @param  mixed               $default 兜底默认值
     * @param  array<string, mixed> $scope  作用域数组
     * @return mixed
     */
    public function get(string $key, mixed $default = null, array $scope = []): mixed
    {
        $definition = $this->getDefinition($key);

        // definition 不存在：直接返回调用方传入的默认值，不经过 cast
        if ($definition === null) {
            return $default;
        }

        $resolvedScope = $this->resolveScope($scope);

        // 从 repository 读取原始值
        $raw = $this->repository->get($key, $resolvedScope);

        if ($raw === null) {
            // repository 无值，按优先级决定回退值
            $raw = $definition->getDefault() ?? $default;
        }

        // 按 definition 类型转换
        return $this->castValue($raw, $definition);
    }

    /**
     * 写入设置值
     *
     * definition 不存在时返回 failure（不抛异常，保持上层健壮性）。
     * nullable 校验：definition.nullable = false 且 value = null 时返回 failure。
     * 写入成功后触发缓存失效，返回 success。
     *
     * @param  string              $key   设置键名
     * @param  mixed               $value 设置值
     * @param  array<string, mixed> $scope 作用域数组
     */
    public function set(string $key, mixed $value, array $scope = []): OperationResult
    {
        $definition = $this->getDefinition($key);

        if ($definition === null) {
            return OperationResult::failure("设置项 [{$key}] 未在 SettingManager 中注册定义，无法写入。");
        }

        // nullable 校验：不可为空但值为 null 时拒绝写入
        if ($value === null && ! $definition->isNullable()) {
            return OperationResult::failure("设置项 [{$key}] 不允许为 null。");
        }

        $resolvedScope = $this->resolveScope($scope);

        $success = $this->repository->set($key, $value, $resolvedScope);

        if (! $success) {
            return OperationResult::failure("设置项 [{$key}] 写入存储层失败。");
        }

        // 写入成功后清除对应缓存键
        $this->forgetCache($key, $resolvedScope);

        return OperationResult::success("设置项 [{$key}] 写入成功。");
    }

    /**
     * 判断指定键在给定作用域下是否存在存储值
     *
     * definition 不存在时直接返回 false。
     *
     * @param  string              $key   设置键名
     * @param  array<string, mixed> $scope 作用域数组
     */
    public function has(string $key, array $scope = []): bool
    {
        if (! isset($this->definitions[$key])) {
            return false;
        }

        return $this->repository->has($key, $this->resolveScope($scope));
    }

    /**
     * 删除指定键在给定作用域下的设置值
     *
     * definition 不存在时返回 skipped（避免上层操作过于脆弱）。
     * 删除成功后触发缓存失效，返回 success。
     *
     * @param  string              $key   设置键名
     * @param  array<string, mixed> $scope 作用域数组
     */
    public function forget(string $key, array $scope = []): OperationResult
    {
        if (! isset($this->definitions[$key])) {
            return OperationResult::skipped("设置项 [{$key}] 未注册定义，跳过删除。");
        }

        $resolvedScope = $this->resolveScope($scope);

        $this->repository->forget($key, $resolvedScope);

        // 删除成功后清除对应缓存键
        $this->forgetCache($key, $resolvedScope);

        return OperationResult::success("设置项 [{$key}] 已删除。");
    }

    /**
     * 规范化作用域数组
     *
     * 优先委托给 scopeResolver；若未注入，则使用内置最小规范化策略：
     * - 空数组补全为 ['type' => 'system']
     * - 其余透传，保证至少有 'type' 字段
     *
     * @param  array<string, mixed> $scope 原始作用域数组
     * @return array<string, mixed> 规范化后的作用域数组
     */
    public function resolveScope(array $scope = []): array
    {
        if ($this->scopeResolver !== null) {
            return $this->scopeResolver->resolve($scope);
        }

        // 内置最小规范化：无 type 则默认为 system
        if (empty($scope) || ! isset($scope['type'])) {
            $scope['type'] = 'system';
        }

        return $scope;
    }

    // -----------------------------------------------------------------------
    // 内部辅助方法
    // -----------------------------------------------------------------------

    /**
     * 按 definition.type 执行类型转换
     *
     * 若无匹配 caster，原值直接返回，不强制转换。
     *
     * @param  mixed             $value      原始值
     * @param  SettingDefinition $definition 设置项定义
     * @return mixed
     */
    protected function castValue(mixed $value, SettingDefinition $definition): mixed
    {
        $caster = $this->casters[$definition->getType()] ?? null;

        if ($caster === null) {
            // 无对应 caster，原值返回
            return $value;
        }

        return $caster->cast($value, $definition);
    }

    /**
     * 清除指定键在给定作用域下的缓存
     *
     * 第一轮为最小预留实现，暂不接入外部 Cache 层。
     * 后续接入 Redis / Laravel Cache 时，在此处补充实际失效逻辑。
     *
     * @param  string              $key           设置键名
     * @param  array<string, mixed> $resolvedScope 已规范化的作用域数组
     */
    protected function forgetCache(string $key, array $resolvedScope): void
    {
        // 预留：缓存键生成规则建议为 "setting:{type}:{extra}:{key}"
        // 例如 "setting:system::mail.driver" 或 "setting:plugin:my-plugin:some.key"
        // 当前暂不实现，后续在此处调用 Cache::forget($cacheKey)
    }
}
