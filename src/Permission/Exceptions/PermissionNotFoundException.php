<?php

declare(strict_types=1);

namespace DBCore\Permission\Exceptions;

use DBCore\Permission\Exceptions\PermissionException;

/**
 * 权限点不存在异常
 *
 * 当操作引用了系统中未注册的权限标识时抛出本异常。
 * 通常发生在权限注册步骤遗漏、插件卸载后残留引用等场景。
 *
 * 常见触发场景：
 * - 尝试将某个未在 core_permissions 表中注册的权限分配给角色
 * - 插件卸载后，其注册的权限点仍被引用
 * - 权限标识拼写错误
 *
 * 设计说明：
 * - 与 AuthorizationException 的区别：本异常表示"权限点本身不存在"，
 *   AuthorizationException 表示"权限点存在但主体不具有"
 * - permissionName 字段便于快速定位问题权限标识
 * - 继承 PermissionException，便于宿主统一捕获授权相关异常
 */
class PermissionNotFoundException extends PermissionException
{
    /**
     * 未找到的权限标识
     */
    protected string $permissionName;

    /**
     * 构造权限点不存在异常
     *
     * @param string          $permissionName 未找到的权限标识
     * @param \Throwable|null $previous       底层抛出的原始异常，可选
     */
    public function __construct(string $permissionName, ?\Throwable $previous = null)
    {
        $this->permissionName = $permissionName;

        parent::__construct(
            message:  "权限点不存在：[{$permissionName}]，请确认已正确注册。",
            code:     0,
            previous: $previous,
        );
    }

    /**
     * 返回未找到的权限标识
     */
    public function getPermissionName(): string
    {
        return $this->permissionName;
    }
}
