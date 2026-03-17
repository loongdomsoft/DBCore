<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 创建插件记录表迁移
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dbcore_plugins', function (Blueprint $table) {
            $table->id();
            $table->string('plugin_id')->unique()->comment('插件唯一标识');
            $table->string('name')->comment('插件名称');
            $table->string('version')->comment('插件版本');
            $table->text('description')->nullable()->comment('插件描述');
            $table->boolean('is_enabled')->default(false)->comment('是否启用');
            $table->boolean('is_installed')->default(true)->comment('是否已安装');
            $table->json('config')->nullable()->comment('插件配置（JSON）');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dbcore_plugins');
    }
};
