<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Permission;

use Illuminate\Support\ServiceProvider;
use Loongdomsoft\DBCore\Permission\Contracts\AuthorizationContract;

/**
 * Permission 模块服务提供者
 *
 * 注册权限与访问控制基础能力，提供 RBAC 能力与授权扩展接口。
 */
class PermissionServiceProvider extends ServiceProvider
{
    /**
     * 注册 Permission 模块服务
     */
    public function register(): void
    {
        $this->app->bindIf(AuthorizationContract::class, PermissionManager::class);
    }

    /**
     * 启动 Permission 模块
     */
    public function boot(): void
    {
        //
    }
}
