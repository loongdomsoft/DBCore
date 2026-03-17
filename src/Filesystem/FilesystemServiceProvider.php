<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Filesystem;

use Illuminate\Support\ServiceProvider;

/**
 * Filesystem 模块服务提供者
 *
 * 注册统一文件系统抽象、磁盘配置接入、文件元数据基础支撑。
 */
class FilesystemServiceProvider extends ServiceProvider
{
    /**
     * 注册 Filesystem 模块服务
     */
    public function register(): void
    {
        //
    }

    /**
     * 启动 Filesystem 模块
     */
    public function boot(): void
    {
        //
    }
}
