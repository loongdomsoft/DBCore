<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| DBCore Web 路由
|--------------------------------------------------------------------------
|
| 本文件定义 DBCore 包对外暴露的 Web 路由。
| 所有路由将由 DBCoreServiceProvider 统一加载，
| 并应用 'web' 中间件组及后台路由前缀。
|
| 第一阶段为骨架占位，具体路由随模块开发逐步补充。
|
*/

// 后台路由分组由 DBCoreServiceProvider 在注册时统一包裹前缀与中间件
// Route::prefix(config('dbcore.admin.prefix'))->middleware(['web', 'auth'])->group(function () {
//     // 模块路由将在各模块 ServiceProvider 中注册
// });
