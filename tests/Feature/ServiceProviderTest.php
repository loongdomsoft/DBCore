<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature;

use DBCore\Tests\TestCase;

/**
 * DBCoreServiceProvider 兼容保留测试（已由 Bootstrap/ 子目录接管）
 *
 * 本文件为早期占位，新的 Provider / Config / Smoke 测试已迁移至：
 *   tests/Feature/Bootstrap/ServiceProviderTest.php
 *   tests/Feature/Bootstrap/ConfigTest.php
 *   tests/Feature/Bootstrap/SmokeTest.php
 *
 * 此处仅保留一个基线断言，确认测试套件本身能够正常运行。
 */
class ServiceProviderTest extends TestCase
{
    /**
     * 确认 dbcore 配置命名空间已加载（基线回归断言）
     */
    public function test_config_namespace_is_loaded(): void
    {
        $this->assertIsArray(config('dbcore'));
    }
}

