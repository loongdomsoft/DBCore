<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| DBCore API 路由
|--------------------------------------------------------------------------
|
| 本文件定义 DBCore 包对外暴露的 API 路由。
| 所有路由将由 DBCoreServiceProvider 统一加载，
| 并应用 'api' 中间件组及统一版本前缀。
|
| 第一阶段为骨架占位，具体路由随模块开发逐步补充。
|
*/

// API 路由分组由 DBCoreServiceProvider 在注册时统一包裹前缀与中间件
// Route::prefix('api/core')->middleware(['api', 'auth:sanctum'])->group(function () {
//     // 模块 API 路由将在各模块 ServiceProvider 中注册
// });
