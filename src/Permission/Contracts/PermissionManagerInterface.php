<?php

declare(strict_types=1);

namespace DBCore\Permission\Contracts;

use DBCore\Permission\Data\PermissionCheckResult;

/**
 * 权限模块管理器契约
 *
 * 定义 Permission 模块对外的统一能力，供 Admin 等模块依赖注入。
 * 仅负责权限判断，不承载角色管理、批量同步、策略注册等复杂能力。
 *
 * 最小核心能力：allows()、denies()、check()，围绕权限码判断展开。
 */
interface PermissionManagerInterface
{
    /**
     * 判断当前上下文是否允许指定权限
     *
     * @param string $permission 权限码，格式建议：module.resource.action
     * @param array<string,mixed> $context 上下文数据
     * @return bool
     */
    public function allows(string $permission, array $context = []): bool;

    /**
     * 判断当前上下文是否拒绝指定权限
     *
     * @param string $permission 权限码
     * @param array<string,mixed> $context 上下文数据
     * @return bool
     */
    public function denies(string $permission, array $context = []): bool;

    /**
     * 执行权限判断并返回完整结果
     *
     * @param string $permission 权限码
     * @param array<string,mixed> $context 上下文数据
     * @return PermissionCheckResult
     */
    public function check(string $permission, array $context = []): PermissionCheckResult;
}
