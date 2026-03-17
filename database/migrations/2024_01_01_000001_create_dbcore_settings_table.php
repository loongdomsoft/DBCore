<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 创建系统配置表迁移
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dbcore_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique()->comment('配置键');
            $table->longText('value')->nullable()->comment('配置值（JSON 编码）');
            $table->string('group')->default('general')->comment('配置分组');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dbcore_settings');
    }
};
