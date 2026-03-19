<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Permission;

use DBCore\Permission\Contracts\PermissionManagerInterface;
use DBCore\Permission\PermissionManager;
use DBCore\Tests\TestCase;

/**
 * PermissionManagerInterface IoC 绑定测试
 *
 * 验证 DBCoreServiceProvider 正确绑定 PermissionManagerInterface，
 * 依赖注入时解析为 PermissionManager 实例。
 */
class PermissionManagerInterfaceTest extends TestCase
{
    /**
     * 容器解析 PermissionManagerInterface 应返回 PermissionManager 实例
     */
    public function test_resolves_permission_manager_interface_to_permission_manager(): void
    {
        $manager = $this->app->make(PermissionManagerInterface::class);

        $this->assertInstanceOf(PermissionManager::class, $manager);
    }
}
