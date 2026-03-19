<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Auth;

use DBCore\Auth\AuthManager;
use DBCore\Auth\Data\CurrentIdentity;
use DBCore\Tests\TestCase;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * AuthManager 行为测试
 *
 * 验证 Auth 模块 MVP 的最小可运行能力：
 * - check()  判断是否已认证
 * - guest()  判断是否为游客
 * - user()   返回当前用户实例
 * - id()     返回当前用户主键值
 * - guard()  返回底层 Laravel Guard 实例
 *
 * 测试环境：使用 Laravel 内置 actingAs() 注入 fake 用户，无需真实数据库。
 */
class AuthManagerTest extends TestCase
{
    /**
     * AuthManager 被测实例
     */
    private AuthManager $manager;

    /**
     * 每个测试方法执行前从容器解析 AuthManager
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = $this->app->make(AuthManager::class);
    }

    // -----------------------------------------------------------------------
    // 游客状态
    // -----------------------------------------------------------------------

    /**
     * 未认证时 check() 应返回 false
     */
    public function test_check_returns_false_when_unauthenticated(): void
    {
        $this->assertFalse($this->manager->check());
    }

    /**
     * 未认证时 guest() 应返回 true
     */
    public function test_guest_returns_true_when_unauthenticated(): void
    {
        $this->assertTrue($this->manager->guest());
    }

    /**
     * 未认证时 user() 应返回 null
     */
    public function test_user_returns_null_when_unauthenticated(): void
    {
        $this->assertNull($this->manager->user());
    }

    /**
     * 未认证时 id() 应返回 null
     */
    public function test_id_returns_null_when_unauthenticated(): void
    {
        $this->assertNull($this->manager->id());
    }

    // -----------------------------------------------------------------------
    // 已认证状态
    // -----------------------------------------------------------------------

    /**
     * actingAs() 注入用户后 check() 应返回 true
     */
    public function test_check_returns_true_when_authenticated(): void
    {
        $user = $this->makeFakeUser(42);
        $this->actingAs($user);

        $this->assertTrue($this->manager->check());
    }

    /**
     * actingAs() 注入用户后 guest() 应返回 false
     */
    public function test_guest_returns_false_when_authenticated(): void
    {
        $this->actingAs($this->makeFakeUser(1));

        $this->assertFalse($this->manager->guest());
    }

    /**
     * actingAs() 注入用户后 user() 应返回该用户实例
     */
    public function test_user_returns_authenticated_user(): void
    {
        $user = $this->makeFakeUser(7);
        $this->actingAs($user);

        $resolved = $this->manager->user();

        $this->assertSame($user, $resolved);
    }

    /**
     * actingAs() 注入用户后 id() 应返回该用户的主键值
     */
    public function test_id_returns_authenticated_user_id(): void
    {
        $this->actingAs($this->makeFakeUser(99));

        $this->assertSame(99, $this->manager->id());
    }

    // -----------------------------------------------------------------------
    // guard()
    // -----------------------------------------------------------------------

    /**
     * guard() 应返回实现了 Guard 契约的底层实例
     */
    public function test_guard_returns_guard_instance(): void
    {
        $guard = $this->manager->guard();

        $this->assertInstanceOf(\Illuminate\Contracts\Auth\Guard::class, $guard);
    }

    /**
     * guard() 传入具体名称应不抛出异常并返回 Guard 实例
     */
    public function test_guard_with_named_guard_returns_guard_instance(): void
    {
        $guard = $this->manager->guard('web');

        $this->assertInstanceOf(\Illuminate\Contracts\Auth\Guard::class, $guard);
    }

    // -----------------------------------------------------------------------
    // context()
    // -----------------------------------------------------------------------

    /**
     * 未认证时 context() 应返回游客上下文
     */
    public function test_context_returns_guest_when_unauthenticated(): void
    {
        $context = $this->manager->context();

        $this->assertInstanceOf(\DBCore\Auth\AuthContext::class, $context);
        $this->assertTrue($context->isGuest());
        $this->assertNull($context->userId);
    }

    /**
     * 已认证时 context() 应返回包含 userId 的上下文
     */
    public function test_context_returns_for_user_when_authenticated(): void
    {
        $this->actingAs($this->makeFakeUser(42));

        $context = $this->manager->context();

        $this->assertInstanceOf(\DBCore\Auth\AuthContext::class, $context);
        $this->assertFalse($context->isGuest());
        $this->assertSame(42, $context->userId);
    }

    // -----------------------------------------------------------------------
    // current()
    // -----------------------------------------------------------------------

    /**
     * 未认证时 current() 应返回 null
     */
    public function test_current_returns_null_when_unauthenticated(): void
    {
        $identity = $this->manager->current();

        $this->assertNull($identity);
    }

    /**
     * 已认证时 current() 应返回 CurrentIdentity 且 id 正确
     */
    public function test_current_returns_identity_when_authenticated(): void
    {
        $this->actingAs($this->makeFakeUser(42));

        $identity = $this->manager->current();

        $this->assertInstanceOf(CurrentIdentity::class, $identity);
        $this->assertTrue($identity->isAuthenticated());
        $this->assertSame(42, $identity->getId());
    }

    // -----------------------------------------------------------------------
    // 辅助方法
    // -----------------------------------------------------------------------

    /**
     * 构造一个带有指定主键的内存 Authenticatable stub
     *
     * 不依赖数据库，仅提供 Authenticatable 契约的最小实现。
     *
     * @param  int $id 用户主键值
     * @return Authenticatable
     */
    private function makeFakeUser(int $id): Authenticatable
    {
        // 使用 Mockery 创建 Authenticatable stub，注入确定性 id
        $user = \Mockery::mock(Authenticatable::class);
        $user->shouldReceive('getAuthIdentifier')->andReturn($id);
        $user->shouldReceive('getAuthIdentifierName')->andReturn('id');
        $user->shouldReceive('getAuthPassword')->andReturn('hashed');
        $user->shouldReceive('getRememberToken')->andReturn(null);
        $user->shouldReceive('getRememberTokenName')->andReturn('remember_token');

        return $user;
    }
}
