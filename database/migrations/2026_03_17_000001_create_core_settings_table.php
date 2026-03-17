<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 创建 core_settings 表 - 系统设置存储
 *
 * 用于持久化 DBCore 系统级别的键值配置项，
 * 支持分组、加密标记，适配 Setting 模块的 database 驱动。
 */
return new class extends Migration
{
    /**
     * 执行迁移：创建 core_settings 表
     */
    public function up(): void
    {
        Schema::create('core_settings', function (Blueprint $table) {
            $table->id();
            // 设置分组，用于按模块隔离配置项
            $table->string('group', 64)->default('general');
            // 配置键，组内唯一
            $table->string('key', 128);
            // 配置值，以 JSON 或纯文本存储
            $table->text('value')->nullable();
            // 是否为加密字段，存储前应先加密
            $table->boolean('is_encrypted')->default(false);
            $table->timestamps();

            // 组合唯一索引，保证 group + key 不重复
            $table->unique(['group', 'key']);
        });
    }

    /**
     * 回滚迁移：删除 core_settings 表
     */
    public function down(): void
    {
        Schema::dropIfExists('core_settings');
    }
};
