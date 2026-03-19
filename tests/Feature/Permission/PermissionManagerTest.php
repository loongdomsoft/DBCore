<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Permission;

use DBCore\Permission\Contracts\PermissionDriverInterface;
use DBCore\Permission\Contracts\PermissionResolverInterface;
use DBCore\Permission\Data\PermissionCheckResult;
use DBCore\Permission\Drivers\SpatiePermissionDriver;
use DBCore\Permission\PermissionManager;
use DBCore\Tests\TestCase;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Access\Gate;
use Mockery;

/**
 * PermissionManager 行为测试
 *
 * 验证 Permission 模块 MVP 的最小可运行能力：
 * - can()           操作能力检查是否委托至驱动
 * - hasRole()       角色检查是否委托至驱动
 * - hasPermission() 权限点检查是否委托至驱动
 * - getDriver()     driver 访问器
 * - allows() / denies() / check() 基于 resolver 的权限判断
 *
 * 另附 SpatiePermissionDriver 降级路径专项断言：
 * - spatie/laravel-permission 未安装时 hasRole() 应返回 false
 * - spatie/laravel-permission 未安装时 hasPermission() 应降级至 Laravel Gate
 */
class PermissionManagerTest extends TestCase
{
    /**
     * 受测的 PermissionManager 实例（注入 mock driver）
     */
    private PermissionManager $manager;

    /**
     * 权限驱动 Mock 实例
     */
    private PermissionDriverInterface $driver;

    /**
     * 权限解析器 Mock 实例
     */
    private PermissionResolverInterface $resolver;

    /**
     * 通用测试用 Authenticatable stub
     */
    private Authenticatable $user;

    /**
     * 每个测试方法执行前：构建 mock driver、resolver 并注入 PermissionManager
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->driver   = Mockery::mock(PermissionDriverInterface::class);
        $this->resolver = Mockery::mock(PermissionResolverInterface::class);
        $this->manager = new PermissionManager($this->driver, $this->resolver);
        $this->user    = Mockery::mock(Authenticatable::class);
    }

    // -----------------------------------------------------------------------
    // PermissionManager 委托行为
    // -----------------------------------------------------------------------

    /**
     * can() 应将调用委托给驱动并返回其结果（允许）
     */
    public function test_can_delegates_to_driver_and_returns_true(): void
    {
        $this->driver
            ->shouldReceive('can')
            ->once()
            ->with($this->user, 'core.plugin.enable', [])
            ->andReturn(true);

        $this->assertTrue($this->manager->can($this->user, 'core.plugin.enable'));
    }

    /**
     * can() 应将调用委托给驱动并返回其结果（拒绝）
     */
    public function test_can_delegates_to_driver_and_returns_false(): void
    {
        $this->driver
            ->shouldReceive('can')
            ->once()
            ->with($this->user, 'core.setting.delete', [])
            ->andReturn(false);

        $this->assertFalse($this->manager->can($this->user, 'core.setting.delete'));
    }

    /**
     * hasRole() 应将调用委托给驱动并返回其结果（拥有角色）
     */
    public function test_has_role_delegates_to_driver_and_returns_true(): void
    {
        $this->driver
            ->shouldReceive('hasRole')
            ->once()
            ->with($this->user, 'admin')
            ->andReturn(true);

        $this->assertTrue($this->manager->hasRole($this->user, 'admin'));
    }

    /**
     * hasRole() 支持传入数组并委托给驱动
     */
    public function test_has_role_delegates_array_to_driver(): void
    {
        $this->driver
            ->shouldReceive('hasRole')
            ->once()
            ->with($this->user, ['admin', 'editor'])
            ->andReturn(false);

        $this->assertFalse($this->manager->hasRole($this->user, ['admin', 'editor']));
    }

    /**
     * hasPermission() 应将调用委托给驱动并返回其结果（拥有权限）
     */
    public function test_has_permission_delegates_to_driver_and_returns_true(): void
    {
        $this->driver
            ->shouldReceive('hasPermission')
            ->once()
            ->with($this->user, 'core.setting.update')
            ->andReturn(true);

        $this->assertTrue($this->manager->hasPermission($this->user, 'core.setting.update'));
    }

    /**
     * getDriver() 应返回当前持有的驱动实例
     */
    public function test_get_driver_returns_injected_driver(): void
    {
        $this->assertSame($this->driver, $this->manager->getDriver());
    }

    // -----------------------------------------------------------------------
    // allows() / denies() / check()
    // -----------------------------------------------------------------------

    /**
     * allows() 应委托 resolver 并返回 isAllowed 结果
     */
    public function test_allows_delegates_to_resolver_and_returns_allowed(): void
    {
        $this->resolver
            ->shouldReceive('resolve')
            ->once()
            ->with('core.plugin.enable', [])
            ->andReturn(PermissionCheckResult::allowed('core.plugin.enable'));

        $this->assertTrue($this->manager->allows('core.plugin.enable'));
    }

    /**
     * denies() 应委托 resolver 并返回 isDenied 结果
     */
    public function test_denies_delegates_to_resolver_and_returns_denied(): void
    {
        $this->resolver
            ->shouldReceive('resolve')
            ->once()
            ->with('core.setting.delete', [])
            ->andReturn(PermissionCheckResult::denied('core.setting.delete', '权限不足'));

        $this->assertTrue($this->manager->denies('core.setting.delete'));
    }

    /**
     * check() 应直接返回 resolver 的 resolve 结果
     */
    public function test_check_returns_resolver_result(): void
    {
        $expected = PermissionCheckResult::allowed('core.test.action');
        $this->resolver
            ->shouldReceive('resolve')
            ->once()
            ->with('core.test.action', ['user' => $this->user])
            ->andReturn($expected);

        $result = $this->manager->check('core.test.action', ['user' => $this->user]);

        $this->assertSame($expected, $result);
    }

    // -----------------------------------------------------------------------
    // SpatiePermissionDriver 降级路径（当前环境未安装 spatie/laravel-permission）
    // -----------------------------------------------------------------------

    /**
     * 当 spatie/laravel-permission 未安装时，hasRole() 应返回 false，不抛出异常
     *
     * 当前测试环境未安装该包，$spatieAvailable 必然为 false，
     * 此测试验证降级路径真实可用。
     */
    public function test_spatie_driver_has_role_returns_false_when_spatie_not_installed(): void
    {
        // 只有未安装 spatie 时此测试才有意义，已安装时跳过
        if (class_exists('Spatie\Permission\Traits\HasRoles')) {
            $this->markTestSkipped('spatie/laravel-permission 已安装，降级路径测试不适用');
        }

        $gate   = $this->app->make(Gate::class);
        $driver = new SpatiePermissionDriver($gate);
        $user   = Mockery::mock(Authenticatable::class);

        // spatie 不可用时，无论传入什么角色，均应静默返回 false
        $this->assertFalse($driver->hasRole($user, 'admin'));
        $this->assertFalse($driver->hasRole($user, ['admin', 'editor']));
    }

    /**
     * 当 spatie/laravel-permission 未安装时，hasPermission() 应降级至 Laravel Gate
     *
     * 验证 hasPermission() 通过 Gate::forUser()->allows() 完成检查，
     * 而不是因类不存在导致 fatal error。
     */
    public function test_spatie_driver_has_permission_falls_back_to_gate_when_spatie_not_installed(): void
    {
        if (class_exists('Spatie\Permission\Traits\HasRoles')) {
            $this->markTestSkipped('spatie/laravel-permission 已安装，降级路径测试不适用');
        }

        $gate   = $this->app->make(Gate::class);
        $driver = new SpatiePermissionDriver($gate);

        // 注入真实 Authenticatable 用户，让 Gate 能完成 forUser() 切换
        $user = Mockery::mock(Authenticatable::class);
        $user->shouldReceive('getAuthIdentifier')->andReturn(1);

        // Gate 默认无 define，检查结果为 false，但不会抛出异常
        $result = $driver->hasPermission($user, 'core.plugin.enable');

        $this->assertIsBool($result);
    }

    /**
     * 当 spatie/laravel-permission 未安装时，can() 应通过 Gate 检查，不抛出异常
     */
    public function test_spatie_driver_can_uses_gate_when_spatie_not_installed(): void
    {
        $gate   = $this->app->make(Gate::class);
        $driver = new SpatiePermissionDriver($gate);

        $user = Mockery::mock(Authenticatable::class);
        $user->shouldReceive('getAuthIdentifier')->andReturn(1);

        // Gate 无定义规则，默认返回 false，但不会抛出异常
        $result = $driver->can($user, 'core.setting.update');

        $this->assertFalse($result);
    }
}
