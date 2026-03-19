<?php

declare(strict_types=1);

namespace DBCore\Permission\Contracts;

use DBCore\Permission\Data\PermissionCheckResult;

/**
 * 权限解析器契约
 *
 * 抽象权限解析逻辑，为后续接 Auth 当前身份、Admin 菜单/页面判定提供适配点。
 * 调用方（PermissionManager）只依赖本接口，不感知底层驱动。
 *
 * 设计原则：
 * - 只做解析契约，不混入业务逻辑
 * - 第一轮只需支撑最小判断
 */
interface PermissionResolverInterface
{
    /**
     * 解析指定权限码的判断结果
     *
     * 根据 context 中的身份等信息，返回该权限码是否允许。
     *
     * @param string $permission 权限码，格式建议：module.resource.action
     * @param array<string,mixed> $context 上下文数据，可含 user、identity 等
     * @return PermissionCheckResult
     */
    public function resolve(string $permission, array $context = []): PermissionCheckResult;
}
