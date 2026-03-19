<?php

declare(strict_types=1);

namespace DBCore\Tests\Unit\Auth;

use DBCore\Auth\AuthContext;
use DBCore\Support\Contracts\ContextInterface;
use PHPUnit\Framework\TestCase;

/**
 * AuthContext 单元测试
 *
 * 验证认证上下文值对象的工厂方法、序列化及 ContextInterface 实现。
 */
class AuthContextTest extends TestCase
{
    /**
     * guest() 应返回游客上下文
     */
    public function test_guest_returns_unauthenticated_context(): void
    {
        $context = AuthContext::guest('web');

        $this->assertTrue($context->isGuest());
        $this->assertNull($context->userId);
        $this->assertSame('web', $context->guard);
        $this->assertFalse($context->authenticated);
    }

    /**
     * forUser() 应返回已认证上下文
     */
    public function test_for_user_returns_authenticated_context(): void
    {
        $context = AuthContext::forUser(42, 'web');

        $this->assertFalse($context->isGuest());
        $this->assertSame(42, $context->userId);
        $this->assertSame('web', $context->guard);
        $this->assertTrue($context->authenticated);
    }

    /**
     * toArray() 应返回正确的关联数组结构
     */
    public function test_to_array_returns_expected_structure(): void
    {
        $context = AuthContext::forUser(1, 'admin');

        $arr = $context->toArray();

        $this->assertArrayHasKey('user_id', $arr);
        $this->assertArrayHasKey('guard', $arr);
        $this->assertArrayHasKey('authenticated', $arr);
        $this->assertSame(1, $arr['user_id']);
        $this->assertSame('admin', $arr['guard']);
        $this->assertTrue($arr['authenticated']);
    }

    /**
     * 游客上下文的 toArray() 应包含 null user_id
     */
    public function test_to_array_guest_has_null_user_id(): void
    {
        $context = AuthContext::guest();

        $arr = $context->toArray();

        $this->assertNull($arr['user_id']);
        $this->assertFalse($arr['authenticated']);
    }

    /**
     * AuthContext 应实现 ContextInterface
     */
    public function test_implements_context_interface(): void
    {
        $context = AuthContext::guest();

        $this->assertInstanceOf(ContextInterface::class, $context);
    }
}
