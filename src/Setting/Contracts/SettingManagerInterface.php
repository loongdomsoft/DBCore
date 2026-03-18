<?php

declare(strict_types=1);

namespace DBCore\Setting\Contracts;

use DBCore\Setting\Data\SettingDefinition;
use DBCore\Support\Results\OperationResult;

/**
 * 设置模块管理器契约接口
 *
 * 作为 Setting 模块对外暴露的统一入口，
 * 聚合设置定义注册、读取、写入、作用域解析、类型转换等核心能力。
 *
 * 调用方通过本接口与 Setting 模块交互，不直接依赖具体实现类。
 *
 * 设计约定：
 * - registerProvider：只在 boot 阶段调用，运行期不动态新增
 * - get / set / has / forget：运行期的读写门面，内部统一走 repository
 * - resolveScope：公开作用域规范化能力，供外部工具类使用
 */
interface SettingManagerInterface
{
    /**
     * 注册设置定义提供者
     *
     * Provider 提供的 groups 与 definitions 将被聚合到 Manager 内部注册表。
     * 若 definition key 重复，抛出 SettingDefinitionException。
     *
     * @param SettingDefinitionProviderInterface $provider 配置定义提供者实例
     */
    public function registerProvider(SettingDefinitionProviderInterface $provider): void;

    /**
     * 返回已注册的设置项定义列表
     *
     * 传入 $group 时只返回对应分组的 definition；
     * 不传时返回全部已注册 definition。
     *
     * @param  string|null          $group 分组 code（可选）
     * @return SettingDefinition[]
     */
    public function getDefinitions(?string $group = null): array;

    /**
     * 根据键名返回单个设置项定义
     *
     * 键名不存在时返回 null，不抛出异常。
     *
     * @param  string                $key 设置键名
     * @return SettingDefinition|null
     */
    public function getDefinition(string $key): ?SettingDefinition;

    /**
     * 读取指定键的设置值
     *
     * 读取逻辑优先级（从高到低）：
     * 1. Repository 已存储的值（按作用域隔离）
     * 2. SettingDefinition 中定义的默认值
     * 3. 调用方传入的 $default
     *
     * 最终值经过 Caster 按 definition.type 转换后返回。
     * 若 definition 不存在，直接返回 $default。
     *
     * @param  string              $key     设置键名
     * @param  mixed               $default 兜底默认值
     * @param  array<string, mixed> $scope  作用域数组
     * @return mixed
     */
    public function get(string $key, mixed $default = null, array $scope = []): mixed;

    /**
     * 写入设置值
     *
     * 若 definition 不存在，返回 failure。
     * 写入成功后触发缓存失效，返回 success。
     *
     * @param  string              $key   设置键名
     * @param  mixed               $value 设置值
     * @param  array<string, mixed> $scope 作用域数组
     * @return OperationResult
     */
    public function set(string $key, mixed $value, array $scope = []): OperationResult;

    /**
     * 判断指定键在给定作用域下是否存在存储值
     *
     * 若 definition 不存在，直接返回 false。
     *
     * @param  string              $key   设置键名
     * @param  array<string, mixed> $scope 作用域数组
     */
    public function has(string $key, array $scope = []): bool;

    /**
     * 删除指定键在给定作用域下的设置值
     *
     * 若 definition 不存在，返回 skipped。
     * 删除成功后触发缓存失效，返回 success。
     *
     * @param  string              $key   设置键名
     * @param  array<string, mixed> $scope 作用域数组
     * @return OperationResult
     */
    public function forget(string $key, array $scope = []): OperationResult;

    /**
     * 规范化作用域数组
     *
     * 委托给 SettingScopeResolverInterface 实现，
     * 输出始终包含 'type' 字段的标准化 scope 数组。
     *
     * @param  array<string, mixed> $scope 原始作用域数组
     * @return array<string, mixed> 规范化后的作用域数组
     */
    public function resolveScope(array $scope = []): array;
}
