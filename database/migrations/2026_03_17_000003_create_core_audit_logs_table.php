<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 创建 core_audit_logs 表 - 操作审计日志
 *
 * 用于记录系统中关键操作的审计信息，
 * 适配 Audit 模块的 database driver 配置。
 */
return new class extends Migration
{
    /**
     * 执行迁移：创建 core_audit_logs 表
     */
    public function up(): void
    {
        Schema::create('core_audit_logs', function (Blueprint $table) {
            $table->id();
            // 操作用户 ID（允许为空，支持系统自动操作的记录）
            $table->unsignedBigInteger('user_id')->nullable();
            // 操作标识，例如 core.setting.update
            $table->string('action', 128);
            // 被操作的模型类型（多态记录目标，可选）
            $table->string('auditable_type', 128)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            // 变更前快照（JSON）
            $table->json('old_values')->nullable();
            // 变更后快照（JSON）
            $table->json('new_values')->nullable();
            // 操作者 IP 地址
            $table->string('ip_address', 45)->nullable();
            // 操作者 User-Agent
            $table->string('user_agent', 512)->nullable();
            $table->timestamps();

            // 常用查询字段建立索引
            $table->index('user_id');
            $table->index('action');
            $table->index(['auditable_type', 'auditable_id']);
            $table->index('created_at');
        });
    }

    /**
     * 回滚迁移：删除 core_audit_logs 表
     */
    public function down(): void
    {
        Schema::dropIfExists('core_audit_logs');
    }
};
