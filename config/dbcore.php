<?php

/*
|--------------------------------------------------------------------------
| DBCore 核心配置文件
|--------------------------------------------------------------------------
|
| 本文件是 DBCore for Laravel + Filament 的主配置入口。
| 宿主应用执行 vendor:publish --tag=dbcore-config 后可在 config/dbcore.php
| 中覆盖任意配置项，包内默认值通过 mergeConfigFrom() 兜底。
|
| 配置分组说明：
|   name         — 包标识信息
|   modules      — 核心模块启用开关
|   plugin       — 插件系统配置
|   audit        — 审计日志配置
|   notification — 通知模块配置
|   api          — API 基础预留配置
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | 包名称与版本
    |--------------------------------------------------------------------------
    |
    | name    用于日志、异常信息等场景的标识。
    | version 跟随包版本号维护，与 composer.json 保持一致。
    |
    */

    'name'    => env('DBCORE_NAME', 'DBCore'),
    'version' => '1.0.0',

    /*
    |--------------------------------------------------------------------------
    | 核心模块启用开关
    |--------------------------------------------------------------------------
    |
    | 每个键对应一个核心模块，值为 true 时模块正常加载，
    | 设为 false 可在不需要某模块的宿主项目中禁用，
    | 减少不必要的 ServiceProvider 注册与资源加载。
    |
    */

    'modules' => [
        // 基础支撑工具集（helpers、macros、traits 等）
        'support'      => env('DBCORE_MODULE_SUPPORT', true),

        // 后台管理入口（Filament Panel、菜单注册等）
        'admin'        => env('DBCORE_MODULE_ADMIN', true),

        // 认证模块（登录、登出、Token 管理等）
        'auth'         => env('DBCORE_MODULE_AUTH', true),

        // 权限模块（角色、权限点、策略绑定等）
        'permission'   => env('DBCORE_MODULE_PERMISSION', true),

        // 插件系统（插件注册、生命周期管理等）
        'plugin'       => env('DBCORE_MODULE_PLUGIN', true),

        // 系统设置（键值存储、缓存、后台配置页等）
        'setting'      => env('DBCORE_MODULE_SETTING', true),

        // 文件系统（上传策略、访问控制、存储适配等）
        'filesystem'   => env('DBCORE_MODULE_FILESYSTEM', true),

        // 审计日志（操作记录、变更快照、日志清理等）
        'audit'        => env('DBCORE_MODULE_AUDIT', true),

        // 通知（站内信、邮件、广播等多频道通知）
        'notification' => env('DBCORE_MODULE_NOTIFICATION', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | 插件系统配置
    |--------------------------------------------------------------------------
    |
    | path          插件根目录，相对于 base_path()。
    | auto_discover 是否在启动时自动扫描并注册插件目录下的插件。
    | state_driver  插件状态（启用/禁用/已安装等）持久化驱动：
    |               'database' — 存入 core_plugins 表（推荐生产使用）
    |               'file'     — 存入 storage/dbcore/plugins-state.json
    |
    */

    'plugin' => [
        'path'          => env('DBCORE_PLUGIN_PATH', 'plugins'),
        'auto_discover' => env('DBCORE_PLUGIN_AUTO_DISCOVER', true),
        'state_driver'  => env('DBCORE_PLUGIN_STATE_DRIVER', 'database'),
    ],

    /*
    |--------------------------------------------------------------------------
    | 审计日志配置
    |--------------------------------------------------------------------------
    |
    | enabled        全局开关，false 时跳过所有审计记录。
    | driver         存储驱动：
    |                'database' — 写入 core_audit_logs 表（推荐）
    |                'log'      — 写入 Laravel 日志文件
    | retention_days 日志保留天数，定时任务超期后自动清理，0 表示永不清理。
    |
    */

    'audit' => [
        'enabled'        => env('DBCORE_AUDIT_ENABLED', true),
        'driver'         => env('DBCORE_AUDIT_DRIVER', 'database'),
        'retention_days' => env('DBCORE_AUDIT_RETENTION_DAYS', 90),
    ],

    /*
    |--------------------------------------------------------------------------
    | 通知模块配置
    |--------------------------------------------------------------------------
    |
    | default_channel 系统默认通知频道，可选值：
    |                 'database' — 站内通知（写入 notifications 表）
    |                 'mail'     — 邮件通知
    |                 'broadcast'— 实时广播通知
    |
    */

    'notification' => [
        'default_channel' => env('DBCORE_NOTIFICATION_CHANNEL', 'database'),
    ],

    /*
    |--------------------------------------------------------------------------
    | API 基础预留配置
    |--------------------------------------------------------------------------
    |
    | foundation_enabled 控制 DBCore 是否对外暴露基础 API 路由。
    |                    当前阶段仅作路由开关预留，具体 API 随模块开发补充。
    |
    */

    'api' => [
        'foundation_enabled' => env('DBCORE_API_ENABLED', false),
    ],

];
