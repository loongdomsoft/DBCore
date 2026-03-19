<?php

declare(strict_types=1);

namespace DBCore\Permission;

use Illuminate\Contracts\Auth\Authenticatable;
use DBCore\Permission\Contracts\PermissionDriverInterface;
use DBCore\Permission\Contracts\PermissionManagerInterface;
use DBCore\Permission\Contracts\PermissionResolverInterface;
use DBCore\Permission\Data\PermissionCheckResult;

/**
 * 权限模块管理器
 *
 * 作为 DBCore Permission 模块对外的统一入口，本质是对权限驱动的轻量适配层。
 *
 * 职责范围（严格限定）：
 * - 持有 PermissionDriverInterface 实现，统一对外暴露权限检查 API
 * - can()           通过 Laravel Gate 检查操作能力（兼容 Policy）
 * - hasRole()       检查用户角色归属
 * - hasPermission() 检查用户权限点
 *
 * 明确不包含的能力（由宿主应用或业务模块自行实现）：
 * - 角色 / 权限点的注册与数据管理
 * - 分配、撤销、同步等变更操作
 * - 权限后台、数据权限、组织层级权限
 *
 * PermissionManager 由 DBCoreServiceProvider 以单例形式绑定到 IoC 容器，
 * 其他模块通过依赖注入获取实例，不应直接 new PermissionManager()。
 *
 * 扩展方向：
 * - 替换驱动：重新绑定 PermissionDriverInterface 至自定义实现
 * - 替换解析器：重新绑定 PermissionResolverInterface 至自定义实现
 */
class PermissionManager implements PermissionManagerInterface
{
    /**
     * 权限驱动实例，封装具体的角色/权限检查逻辑
     */
    protected PermissionDriverInterface $driver;

    /**
     * 权限解析器，负责将权限码 + 上下文转为 PermissionCheckResult
     */
    protected PermissionResolverInterface $resolver;

    /**
     * 构造权限模块管理器实例
     *
     * @param PermissionDriverInterface   $driver   权限驱动，由 IoC 容器自动注入
     * @param PermissionResolverInterface $resolver 权限解析器，由 IoC 容器自动注入
     */
    public function __construct(
        PermissionDriverInterface $driver,
        PermissionResolverInterface $resolver,
    ) {
        $this->driver   = $driver;
        $this->resolver = $resolver;
    }

    /**
     * 判断当前上下文是否允许指定权限
     */
    public function allows(string $permission, array $context = []): bool
    {
        return $this->resolver->resolve($permission, $context)->isAllowed();
    }

    /**
     * 判断当前上下文是否拒绝指定权限
     */
    public function denies(string $permission, array $context = []): bool
    {
        return $this->resolver->resolve($permission, $context)->isDenied();
    }

    /**
     * 执行权限判断并返回完整结果
     */
    public function check(string $permission, array $context = []): PermissionCheckResult
    {
        return $this->resolver->resolve($permission, $context);
    }

    /**
     * 判断用户是否拥有指定操作能力
     *
     * 委托给驱动执行，驱动内部通过 Laravel Gate 检查，
     * 兼容通过 Policy 或 Gate::define() 注册的授权规则。
     *
     * @param  Authenticatable $user      已认证用户实例
     * @param  string          $ability   操作能力标识，建议格式：module.resource.action
     * @param  mixed           $arguments Gate 检查附加参数（如 Model 实例）
     * @return bool
     */
    public function can(Authenticatable $user, string $ability, mixed $arguments = []): bool
    {
        return $this->driver->can($user, $ability, $arguments);
    }

    /**
     * 判断用户是否拥有指定角色
     *
     * 传入数组时要求用户**同时拥有所有**列出的角色。
     *
     * @param  Authenticatable $user  已认证用户实例
     * @param  string|string[] $roles 角色标识或角色标识数组
     * @return bool
     */
    public function hasRole(Authenticatable $user, string|array $roles): bool
    {
        return $this->driver->hasRole($user, $roles);
    }

    /**
     * 判断用户是否拥有指定权限点
     *
     * 传入数组时要求用户**同时拥有所有**列出的权限点。
     * 权限可通过角色间接获得，也可直接分配给用户，驱动负责聚合两种来源。
     *
     * @param  Authenticatable $user        已认证用户实例
     * @param  string|string[] $permissions 权限标识或权限标识数组
     * @return bool
     */
    public function hasPermission(Authenticatable $user, string|array $permissions): bool
    {
        return $this->driver->hasPermission($user, $permissions);
    }

    /**
     * 返回当前使用的权限驱动实例
     *
     * 供需要直接访问驱动扩展能力的调用方使用，
     * 正常权限检查应优先使用本类的 can() / hasRole() / hasPermission()。
     *
     * @return PermissionDriverInterface
     */
    public function getDriver(): PermissionDriverInterface
    {
        return $this->driver;
    }
}
