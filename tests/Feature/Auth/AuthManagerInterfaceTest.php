<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Auth;

use DBCore\Auth\AuthManager;
use DBCore\Auth\Contracts\AuthManagerInterface;
use DBCore\Tests\TestCase;

/**
 * AuthManagerInterface IoC 绑定测试
 *
 * 验证 DBCoreServiceProvider 正确绑定 AuthManagerInterface，
 * 依赖注入时解析为 AuthManager 实例。
 */
class AuthManagerInterfaceTest extends TestCase
{
    /**
     * 容器解析 AuthManagerInterface 应返回 AuthManager 实例
     */
    public function test_resolves_auth_manager_interface_to_auth_manager(): void
    {
        $manager = $this->app->make(AuthManagerInterface::class);

        $this->assertInstanceOf(AuthManager::class, $manager);
    }
}
