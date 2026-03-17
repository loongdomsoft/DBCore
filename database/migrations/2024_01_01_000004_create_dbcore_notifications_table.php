<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 创建站内通知表迁移
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dbcore_notifications', function (Blueprint $table) {
            $table->uuid('id')->primary()->comment('通知 ID');
            $table->string('type')->comment('通知类型（类名）');
            $table->morphs('notifiable');
            $table->text('data')->comment('通知数据（JSON）');
            $table->timestamp('read_at')->nullable()->comment('阅读时间');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dbcore_notifications');
    }
};
