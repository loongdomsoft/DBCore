<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Bootstrap;

use DBCore\Contracts\SettingRepositoryInterface;
use DBCore\Filesystem\FilesystemManager;
use DBCore\Plugin\PluginManager;
use DBCore\Setting\SettingManager;
use DBCore\Auth\AuthManager;
use DBCore\Permission\PermissionManager;
use DBCore\Admin\AdminManager;
use DBCore\Tests\TestCase;

/**
 * 基础启动链路冒烟测试
 *
 * 验证 DBCore 第二阶段核心三件套（Setting / Plugin / Filesystem）
 * 在 IoC 容器中能够被无异常解析，确保 ServiceProvider 绑定链路完整。
 *
 * 冒烟测试只关心"能否正常解析实例"，不验证实例的具体行为。
 * 行为测试由各模块的 Unit / Feature 测试分别覆盖。
 */
class SmokeTest extends TestCase
{
    /**
     * SettingRepositoryInterface 应可从容器中解析
     *
     * 验证 Contract -> Implementation 绑定已由 registerCoreBindings() 完成。
     */
    public function test_setting_repository_contract_resolves(): void
    {
        $instance = $this->app->make(SettingRepositoryInterface::class);

        $this->assertInstanceOf(SettingRepositoryInterface::class, $instance);
    }

    /**
     * SettingManager 应可从容器中解析
     *
     * 验证单例绑定与构造函数依赖注入（SettingRepositoryInterface）均正常。
     */
    public function test_setting_manager_resolves(): void
    {
        $instance = $this->app->make(SettingManager::class);

        $this->assertInstanceOf(SettingManager::class, $instance);
    }

    /**
     * SettingManager 应以单例方式存在于容器中
     *
     * 两次解析返回同一实例，确认 singleton() 绑定生效。
     */
    public function test_setting_manager_is_singleton(): void
    {
        $first  = $this->app->make(SettingManager::class);
        $second = $this->app->make(SettingManager::class);

        $this->assertSame($first, $second);
    }

    /**
     * PluginManager 应可从容器中解析
     *
     * 验证 PluginRegistry 与 PluginLifecycle 能被容器递归自动解析并注入。
     */
    public function test_plugin_manager_resolves(): void
    {
        $instance = $this->app->make(PluginManager::class);

        $this->assertInstanceOf(PluginManager::class, $instance);
    }

    /**
     * PluginManager 应以单例方式存在于容器中
     */
    public function test_plugin_manager_is_singleton(): void
    {
        $first  = $this->app->make(PluginManager::class);
        $second = $this->app->make(PluginManager::class);

        $this->assertSame($first, $second);
    }

    /**
     * FilesystemManager 应可从容器中解析
     *
     * 验证 Application 实例能被容器自动注入。
     */
    public function test_filesystem_manager_resolves(): void
    {
        $instance = $this->app->make(FilesystemManager::class);

        $this->assertInstanceOf(FilesystemManager::class, $instance);
    }

    /**
     * FilesystemManager 应以单例方式存在于容器中
     */
    public function test_filesystem_manager_is_singleton(): void
    {
        $first  = $this->app->make(FilesystemManager::class);
        $second = $this->app->make(FilesystemManager::class);

        $this->assertSame($first, $second);
    }

    /**
     * 整个基础启动链路不应抛出任何异常
     *
     * 创建一个完整的依赖解析序列，确认从 ServiceProvider 到各 Manager
     * 实例的完整初始化路径均无异常中断。
     */
    public function test_bootstrap_chain_throws_no_exceptions(): void
    {
        $this->expectNotToPerformAssertions();

        // 按依赖层次依次解析，模拟宿主应用启动时的实际调用顺序
        $this->app->make(SettingRepositoryInterface::class);
        $this->app->make(SettingManager::class);
        $this->app->make(PluginManager::class);
        $this->app->make(FilesystemManager::class);
        $this->app->make(AuthManager::class);
        $this->app->make(PermissionManager::class);
        $this->app->make(AdminManager::class);
    }

    // -----------------------------------------------------------------------
    // Auth / Permission / Admin 模块
    // -----------------------------------------------------------------------

    /**
     * AuthManager 应可从容器中解析
     *
     * 验证 CurrentUserResolverInterface -> LaravelCurrentUserResolver 绑定
     * 及 AuthManager 单例绑定均由 registerCoreBindings() 正确完成。
     */
    public function test_auth_manager_resolves(): void
    {
        $instance = $this->app->make(AuthManager::class);

        $this->assertInstanceOf(AuthManager::class, $instance);
    }

    /**
     * AuthManager 应以单例方式存在于容器中
     */
    public function test_auth_manager_is_singleton(): void
    {
        $first  = $this->app->make(AuthManager::class);
        $second = $this->app->make(AuthManager::class);

        $this->assertSame($first, $second);
    }

    /**
     * PermissionManager 应可从容器中解析
     *
     * 验证 PermissionDriverInterface -> SpatiePermissionDriver 绑定
     * 及 PermissionManager 单例绑定均由 registerCoreBindings() 正确完成。
     */
    public function test_permission_manager_resolves(): void
    {
        $instance = $this->app->make(PermissionManager::class);

        $this->assertInstanceOf(PermissionManager::class, $instance);
    }

    /**
     * PermissionManager 应以单例方式存在于容器中
     */
    public function test_permission_manager_is_singleton(): void
    {
        $first  = $this->app->make(PermissionManager::class);
        $second = $this->app->make(PermissionManager::class);

        $this->assertSame($first, $second);
    }

    /**
     * AdminManager 应可从容器中解析
     *
     * 验证 PanelRegistry / NavigationRegistry / AdminManager 三个单例绑定
     * 均由 registerCoreBindings() 正确完成，容器可递归自动注入依赖。
     */
    public function test_admin_manager_resolves(): void
    {
        $instance = $this->app->make(AdminManager::class);

        $this->assertInstanceOf(AdminManager::class, $instance);
    }

    /**
     * AdminManager 应以单例方式存在于容器中
     */
    public function test_admin_manager_is_singleton(): void
    {
        $first  = $this->app->make(AdminManager::class);
        $second = $this->app->make(AdminManager::class);

        $this->assertSame($first, $second);
    }
}
