<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 创建 core_plugins 表 - 插件状态注册表
 *
 * 用于记录已安装插件的元信息及其生命周期状态，
 * 适配 Plugin 模块的 database state_driver 配置。
 */
return new class extends Migration
{
    /**
     * 执行迁移：创建 core_plugins 表
     */
    public function up(): void
    {
        Schema::create('core_plugins', function (Blueprint $table) {
            $table->id();
            // 插件唯一标识，例如 vendor/plugin-name
            $table->string('identifier', 128)->unique();
            // 插件显示名称
            $table->string('name', 128);
            // 已安装版本
            $table->string('version', 32)->nullable();
            // 插件状态：installed | enabled | disabled | uninstalled
            $table->string('status', 32)->default('installed');
            // 插件元信息 JSON，例如作者、描述、入口类等
            $table->json('meta')->nullable();
            $table->timestamps();

            // 常用查询字段建立索引，支持按状态过滤插件列表
            $table->index('status');
        });
    }

    /**
     * 回滚迁移：删除 core_plugins 表
     */
    public function down(): void
    {
        Schema::dropIfExists('core_plugins');
    }
};
