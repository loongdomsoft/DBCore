<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * DBCore 数据库 Seeder 入口
 *
 * 用于在开发或测试环境初始化 DBCore 基础数据。
 * 生产环境部署应谨慎执行，仅用于必要的基础配置初始化。
 */
class DatabaseSeeder extends Seeder
{
    /**
     * 执行数据填充
     *
     * 按模块顺序依次调用各子 Seeder，
     * 确保有依赖关系的数据按正确顺序写入。
     */
    public function run(): void
    {
        // 后续各模块 Seeder 在此按顺序调用，例如：
        // $this->call(CoreSettingSeeder::class);
    }
}
