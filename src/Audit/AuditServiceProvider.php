<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Audit;

use Illuminate\Support\ServiceProvider;

/**
 * Audit 模块服务提供者
 *
 * 注册审计日志、操作追踪、模型行为记录等基础能力。
 */
class AuditServiceProvider extends ServiceProvider
{
    /**
     * 注册 Audit 模块服务
     */
    public function register(): void
    {
        //
    }

    /**
     * 启动 Audit 模块
     */
    public function boot(): void
    {
        //
    }
}
