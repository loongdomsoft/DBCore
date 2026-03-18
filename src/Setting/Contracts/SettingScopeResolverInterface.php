<?php

declare(strict_types=1);

namespace DBCore\Setting\Contracts;

/**
 * 设置作用域解析契约接口
 *
 * 负责将调用方传入的原始 scope 数组规范化为统一格式，
 * 确保下游的 repository 和 Manager 操作使用一致的作用域结构。
 *
 * 设计目标：
 * - 第一轮只做规范化（补全默认值、归一化 type 字段）
 * - 不做复杂上下文推导（如从当前登录用户推断 scope）
 * - 上下文感知实现可在第二轮通过本接口扩展
 *
 * 输出格式保证：
 * - 返回数组始终包含 'type' 字段
 * - system 级的 scope 至少为 ['type' => 'system']
 * - app 级的 scope 包含 ['type' => 'app', 'app' => '...']
 * - plugin 级的 scope 包含 ['type' => 'plugin', 'plugin' => '...']
 */
interface SettingScopeResolverInterface
{
    /**
     * 规范化 scope 数组
     *
     * 将原始 scope 数组补全缺失字段、归一化 type 值，
     * 返回结构一致的 scope 数组。
     *
     * @param  array<string, mixed> $scope 原始作用域数组，可为空
     * @return array<string, mixed> 规范化后的作用域数组
     */
    public function resolve(array $scope = []): array;
}
