<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Auth;

use Illuminate\Support\ServiceProvider;

/**
 * Auth 模块服务提供者
 *
 * 注册认证基础能力，包括用户身份识别、登录上下文、认证扩展接口。
 */
class AuthServiceProvider extends ServiceProvider
{
    /**
     * 注册 Auth 模块服务
     */
    public function register(): void
    {
        //
    }

    /**
     * 启动 Auth 模块
     */
    public function boot(): void
    {
        //
    }
}
