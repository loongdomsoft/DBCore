<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 创建审计日志表迁移
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dbcore_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event')->comment('事件名称');
            $table->nullableMorphs('subject');
            $table->nullableMorphs('target');
            $table->json('context')->nullable()->comment('附加上下文（JSON）');
            $table->string('ip_address', 45)->nullable()->comment('IP 地址');
            $table->string('user_agent')->nullable()->comment('客户端 UA');
            $table->timestamp('created_at')->useCurrent()->comment('记录时间');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dbcore_audit_logs');
    }
};
