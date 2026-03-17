<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 创建 dbcore_settings 表 - 系统设置存储
 *
 * 用于持久化 DBCore 系统级别的键值配置项。
 * 表名默认值与 config('dbcore.setting.table') 的默认语义保持一致。
 */
return new class extends Migration
{
    /**
     * 执行迁移：创建 dbcore_settings 表
     */
    public function up(): void
    {
        Schema::create('dbcore_settings', function (Blueprint $table) {
            $table->id();
            // 配置键，全局唯一标识符，建议使用 "group.key" 格式（如 "mail.driver"）
            $table->string('key', 191)->unique();
            // 配置值，以纯文本或 JSON 字符串形式存储，由 Repository 层负责序列化
            $table->text('value')->nullable();
            // 配置值的数据类型标识，用于读取时反序列化（string / int / bool / json）
            $table->string('type', 32)->default('string');
            $table->timestamps();
        });
    }

    /**
     * 回滚迁移：删除 dbcore_settings 表
     */
    public function down(): void
    {
        Schema::dropIfExists('dbcore_settings');
    }
};
