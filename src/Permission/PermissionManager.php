<?php

declare(strict_types=1);

namespace DBCore\Permission;

use DBCore\Permission\Contracts\AuthorizableInterface;
use DBCore\Permission\Contracts\PermissionCheckerInterface;
use DBCore\Permission\DTOs\PermissionAssignment;
use DBCore\Permission\Enums\PermissionEffect;
use DBCore\Permission\Exceptions\AuthorizationException;
use DBCore\Permission\Exceptions\PermissionNotFoundException;
use DBCore\Permission\Models\Permission;
use DBCore\Permission\Models\Role;
use DBCore\Permission\Models\RolePermission;
use DBCore\Permission\Models\UserRole;
use DBCore\Permission\PermissionContext;

/**
 * 权限模块管理器
 *
 * 作为 Permission 模块对外的统一入口，提供以下核心能力：
 *
 * - 权限检查委托：持有 PermissionCheckerInterface 实现，
 *   can() / cannot() / hasRole() / hasPermission() 均委托给 Checker 执行
 * - 授权断言：authorize()，检查失败时直接抛出 AuthorizationException（对应 HTTP 403）
 * - 权限分配：assign()，将角色分配给用户，或将权限分配给角色
 * - 权限撤销：revoke()，撤销分配关系
 * - 权限注册：register()，由插件或模块在 boot() 阶段注册权限点
 * - 角色注册：registerRole()，注册或更新角色定义
 * - 上下文构建：contextFor()，为指定主体构建当前授权上下文快照
 *
 * PermissionManager 通常由 DBCoreServiceProvider 以单例形式绑定到 IoC 容器，
 * 其他模块通过依赖注入获取实例，不应直接 new PermissionManager()。
 *
 * 扩展方向：
 * - 替换 PermissionCheckerInterface 实现以接入缓存层或外部策略服务
 * - 插件在 boot() 阶段调用 register() 注册专属权限点
 * - 未来可扩展菜单授权、字段权限等能力而不修改本类接口
 */
class PermissionManager
{
    /**
     * 默认 guard 名称
     */
    protected string $defaultGuard;

    /**
     * 权限检查器实例
     *
     * 由外部通过构造函数注入，实现与具体 RBAC 策略的解耦。
     */
    protected ?PermissionCheckerInterface $checker;

    /**
     * 构造权限模块管理器实例
     *
     * @param string                        $defaultGuard 默认 guard 名称，默认 "web"
     * @param PermissionCheckerInterface|null $checker    权限检查器实现，可延迟注入
     */
    public function __construct(
        string $defaultGuard = 'web',
        ?PermissionCheckerInterface $checker = null,
    ) {
        $this->defaultGuard = $defaultGuard;
        $this->checker      = $checker;
    }

    /**
     * 设置权限检查器实现
     *
     * 允许在 ServiceProvider::boot() 阶段延迟绑定具体实现。
     *
     * @param  PermissionCheckerInterface $checker 权限检查器实例
     * @return void
     */
    public function setChecker(PermissionCheckerInterface $checker): void
    {
        $this->checker = $checker;
    }

    // -----------------------------------------------------------------------
    // 权限检查方法
    // -----------------------------------------------------------------------

    /**
     * 判断主体是否可执行指定操作
     *
     * @param  int|string  $userId  主体唯一标识
     * @param  string      $ability 操作标识，格式：module.resource.action
     * @param  string|null $guard   guard 名称，null 使用默认
     * @return bool
     */
    public function can(int|string $userId, string $ability, ?string $guard = null): bool
    {
        // 委托给注入的检查器执行，未设置检查器时默认拒绝访问
        return $this->checker?->can($userId, $ability, $guard ?? $this->defaultGuard) ?? false;
    }

    /**
     * 判断主体是否不可执行指定操作
     *
     * @param  int|string  $userId  主体唯一标识
     * @param  string      $ability 操作标识
     * @param  string|null $guard   guard 名称，null 使用默认
     * @return bool
     */
    public function cannot(int|string $userId, string $ability, ?string $guard = null): bool
    {
        return ! $this->can($userId, $ability, $guard);
    }

    /**
     * 判断主体是否拥有指定角色
     *
     * @param  int|string  $userId   主体唯一标识
     * @param  string      $roleName 角色标识名称
     * @param  string|null $guard    guard 名称，null 使用默认
     * @return bool
     */
    public function hasRole(int|string $userId, string $roleName, ?string $guard = null): bool
    {
        return $this->checker?->hasRole($userId, $roleName, $guard ?? $this->defaultGuard) ?? false;
    }

    /**
     * 判断主体是否拥有指定权限点
     *
     * @param  int|string  $userId         主体唯一标识
     * @param  string      $permissionName 权限标识
     * @param  string|null $guard          guard 名称，null 使用默认
     * @return bool
     */
    public function hasPermission(int|string $userId, string $permissionName, ?string $guard = null): bool
    {
        return $this->checker?->hasPermission($userId, $permissionName, $guard ?? $this->defaultGuard) ?? false;
    }

    /**
     * 授权断言：无权限时直接抛出 AuthorizationException
     *
     * 适合在 Controller / Service 入口处做强制权限门控，
     * HTTP 层应将 AuthorizationException 转换为 403 Forbidden 响应。
     *
     * @param  int|string  $userId  主体唯一标识
     * @param  string      $ability 操作标识
     * @param  string|null $guard   guard 名称，null 使用默认
     * @return void
     *
     * @throws AuthorizationException 无权限时抛出
     */
    public function authorize(int|string $userId, string $ability, ?string $guard = null): void
    {
        $guardName = $guard ?? $this->defaultGuard;

        if (! $this->can($userId, $ability, $guardName)) {
            // 权限检查未通过，抛出授权异常供上层处理
            throw new AuthorizationException($ability, $guardName);
        }
    }

    // -----------------------------------------------------------------------
    // 分配与撤销方法
    // -----------------------------------------------------------------------

    /**
     * 执行权限或角色分配
     *
     * 支持以下两种场景：
     * - subjectType = "user"，objectType = "role"：将角色分配给用户
     * - subjectType = "role"，objectType = "permission"：将权限分配给角色
     *
     * @param  PermissionAssignment $assignment 分配关系 DTO
     * @return void
     *
     * @throws PermissionNotFoundException 权限点未注册时抛出
     */
    public function assign(PermissionAssignment $assignment): void
    {
        if ($assignment->objectType === 'role' && $assignment->subjectType === 'user') {
            // 将角色分配给用户：写入 core_user_roles 表
            UserRole::firstOrCreate([
                'user_id'    => $assignment->subjectId,
                'user_type'  => $assignment->subjectType,
                'role_id'    => $this->resolveRoleId($assignment->objectName),
                'guard_name' => $assignment->guard ?? $this->defaultGuard,
            ]);

            return;
        }

        if ($assignment->objectType === 'permission' && $assignment->subjectType === 'role') {
            // 将权限分配给角色：写入 core_role_permissions 表
            RolePermission::firstOrCreate(
                [
                    'role_id'       => $this->resolveRoleId($assignment->subjectId),
                    'permission_id' => $this->resolvePermissionId($assignment->objectName),
                ],
                // 若首次创建则同时写入授权效果
                ['effect' => $assignment->effect->value],
            );
        }
    }

    /**
     * 撤销权限或角色分配
     *
     * 按 PermissionAssignment 描述的关系删除对应分配记录。
     *
     * @param  PermissionAssignment $assignment 分配关系 DTO
     * @return void
     */
    public function revoke(PermissionAssignment $assignment): void
    {
        if ($assignment->objectType === 'role' && $assignment->subjectType === 'user') {
            // 撤销用户的角色分配
            UserRole::where([
                'user_id'    => $assignment->subjectId,
                'user_type'  => $assignment->subjectType,
                'role_id'    => $this->resolveRoleId($assignment->objectName),
                'guard_name' => $assignment->guard ?? $this->defaultGuard,
            ])->delete();

            return;
        }

        if ($assignment->objectType === 'permission' && $assignment->subjectType === 'role') {
            // 撤销角色的权限分配
            RolePermission::where([
                'role_id'       => $this->resolveRoleId($assignment->subjectId),
                'permission_id' => $this->resolvePermissionId($assignment->objectName),
            ])->delete();
        }
    }

    // -----------------------------------------------------------------------
    // 注册方法（供模块/插件 boot 阶段调用）
    // -----------------------------------------------------------------------

    /**
     * 注册一个权限点
     *
     * 幂等操作：若已存在同名权限点则静默跳过，不重复写入。
     * 由各模块或插件在 ServiceProvider::boot() 阶段调用。
     *
     * @param  string      $name        权限标识，格式：module.resource.action
     * @param  string      $displayName 权限显示名称（中文）
     * @param  string      $module      所属模块标识，例如 "plugin"
     * @param  string|null $guard       guard 名称，null 使用默认
     * @param  string|null $description 权限描述，可选
     * @return Permission  新建或已存在的权限模型实例
     */
    public function register(
        string $name,
        string $displayName,
        string $module,
        ?string $guard = null,
        ?string $description = null,
    ): Permission {
        // firstOrCreate 保证幂等性，避免重复注册同一权限点
        return Permission::firstOrCreate(
            ['name' => $name, 'guard_name' => $guard ?? $this->defaultGuard],
            [
                'display_name' => $displayName,
                'module'       => $module,
                'description'  => $description,
            ],
        );
    }

    /**
     * 注册一个角色
     *
     * 幂等操作：若已存在同名角色则静默跳过，不重复写入。
     * 由各模块或插件在 ServiceProvider::boot() 阶段调用。
     *
     * @param  string      $name        角色标识名称（slug）
     * @param  string      $displayName 角色显示名称（中文）
     * @param  string|null $guard       guard 名称，null 使用默认
     * @param  string|null $description 角色描述，可选
     * @return Role        新建或已存在的角色模型实例
     */
    public function registerRole(
        string $name,
        string $displayName,
        ?string $guard = null,
        ?string $description = null,
    ): Role {
        return Role::firstOrCreate(
            ['name' => $name, 'guard_name' => $guard ?? $this->defaultGuard],
            [
                'display_name' => $displayName,
                'description'  => $description,
            ],
        );
    }

    // -----------------------------------------------------------------------
    // 上下文构建
    // -----------------------------------------------------------------------

    /**
     * 为指定主体构建当前授权上下文快照
     *
     * 从数据库查询主体的角色列表，构建 PermissionContext 值对象。
     * 适用于需要在日志、审计或响应头中附加授权上下文的场景。
     *
     * @param  int|string  $userId   主体唯一标识
     * @param  string      $ability  当前正在检查的操作标识
     * @param  string|null $guard    guard 名称，null 使用默认
     * @return PermissionContext
     */
    public function contextFor(int|string $userId, string $ability, ?string $guard = null): PermissionContext
    {
        $guardName = $guard ?? $this->defaultGuard;

        // 查询主体当前拥有的角色名称列表
        $roleNames = UserRole::where('user_id', $userId)
            ->where('guard_name', $guardName)
            ->with('role')
            ->get()
            ->pluck('role.name')
            ->filter()
            ->values()
            ->all();

        $authorized = $this->can($userId, $ability, $guardName);

        return $authorized
            ? PermissionContext::allow($userId, $guardName, $roleNames)
            : PermissionContext::deny($userId, $guardName, $roleNames);
    }

    // -----------------------------------------------------------------------
    // 内部辅助方法
    // -----------------------------------------------------------------------

    /**
     * 根据角色名称解析角色 ID
     *
     * @param  int|string $nameOrId 角色名称（slug）或 ID
     * @return int 角色 ID
     *
     * @throws PermissionNotFoundException 角色未注册时抛出
     */
    protected function resolveRoleId(int|string $nameOrId): int
    {
        if (is_int($nameOrId)) {
            return $nameOrId;
        }

        $role = Role::where('name', $nameOrId)->first();

        if ($role === null) {
            throw new PermissionNotFoundException("role:{$nameOrId}");
        }

        return (int) $role->getKey();
    }

    /**
     * 根据权限标识名称解析权限 ID
     *
     * @param  string $name 权限标识，格式：module.resource.action
     * @return int 权限 ID
     *
     * @throws PermissionNotFoundException 权限点未注册时抛出
     */
    protected function resolvePermissionId(string $name): int
    {
        $permission = Permission::where('name', $name)->first();

        if ($permission === null) {
            throw new PermissionNotFoundException($name);
        }

        return (int) $permission->getKey();
    }
}
