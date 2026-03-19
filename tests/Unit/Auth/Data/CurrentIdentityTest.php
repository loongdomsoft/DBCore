<?php

declare(strict_types=1);

namespace DBCore\Tests\Unit\Auth\Data;

use DBCore\Auth\Data\CurrentIdentity;
use PHPUnit\Framework\TestCase;

/**
 * CurrentIdentity 单元测试
 *
 * 验证当前身份数据对象的构造、getter 及 toArray 行为。
 */
class CurrentIdentityTest extends TestCase
{
    /**
     * 构造时 id 为 null 时 isAuthenticated 应返回 false
     */
    public function test_is_authenticated_returns_false_when_id_is_null(): void
    {
        $identity = new CurrentIdentity(id: null);

        $this->assertFalse($identity->isAuthenticated());
    }

    /**
     * 构造时 id 存在时 isAuthenticated 应返回 true
     */
    public function test_is_authenticated_returns_true_when_id_exists(): void
    {
        $identity = new CurrentIdentity(id: 1);

        $this->assertTrue($identity->isAuthenticated());
    }

    /**
     * getId 应返回构造时传入的 id
     */
    public function test_get_id_returns_constructor_value(): void
    {
        $identity = new CurrentIdentity(id: 42);

        $this->assertSame(42, $identity->getId());
    }

    /**
     * getName、getEmail、getGuard、getProvider 应返回构造时传入的值
     */
    public function test_getters_return_constructor_values(): void
    {
        $identity = new CurrentIdentity(
            id:       1,
            name:     'Admin',
            email:    'admin@example.com',
            guard:    'web',
            provider: 'users',
        );

        $this->assertSame('Admin', $identity->getName());
        $this->assertSame('admin@example.com', $identity->getEmail());
        $this->assertSame('web', $identity->getGuard());
        $this->assertSame('users', $identity->getProvider());
    }

    /**
     * getMetadata 应返回构造时传入的 metadata
     */
    public function test_get_metadata_returns_constructor_value(): void
    {
        $meta = ['role' => 'admin'];
        $identity = new CurrentIdentity(id: 1, metadata: $meta);

        $this->assertSame($meta, $identity->getMetadata());
    }

    /**
     * toArray 应返回稳定的关联数组结构
     */
    public function test_to_array_returns_expected_structure(): void
    {
        $identity = new CurrentIdentity(
            id:       1,
            name:     'Test',
            email:    'test@example.com',
            guard:    'admin',
            provider: 'users',
            metadata: ['extra' => 'value'],
        );

        $arr = $identity->toArray();

        $this->assertArrayHasKey('id', $arr);
        $this->assertArrayHasKey('name', $arr);
        $this->assertArrayHasKey('email', $arr);
        $this->assertArrayHasKey('guard', $arr);
        $this->assertArrayHasKey('provider', $arr);
        $this->assertArrayHasKey('metadata', $arr);
        $this->assertSame(1, $arr['id']);
        $this->assertSame('Test', $arr['name']);
        $this->assertSame('test@example.com', $arr['email']);
        $this->assertSame('admin', $arr['guard']);
        $this->assertSame('users', $arr['provider']);
        $this->assertSame(['extra' => 'value'], $arr['metadata']);
    }
}
