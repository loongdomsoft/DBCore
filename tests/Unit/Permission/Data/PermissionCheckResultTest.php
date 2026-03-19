<?php

declare(strict_types=1);

namespace DBCore\Tests\Unit\Permission\Data;

use DBCore\Permission\Data\PermissionCheckResult;
use PHPUnit\Framework\TestCase;

/**
 * PermissionCheckResult 单元测试
 *
 * 验证权限判断结果数据对象的构造、getter 及 toArray 行为。
 */
class PermissionCheckResultTest extends TestCase
{
    /**
     * allowed() 工厂方法应返回 isAllowed 为 true 的结果
     */
    public function test_allowed_factory_returns_allowed_result(): void
    {
        $result = PermissionCheckResult::allowed('core.plugin.enable');

        $this->assertTrue($result->isAllowed());
        $this->assertFalse($result->isDenied());
        $this->assertSame('core.plugin.enable', $result->getPermission());
        $this->assertNull($result->getReason());
    }

    /**
     * denied() 工厂方法应返回 isDenied 为 true 的结果
     */
    public function test_denied_factory_returns_denied_result(): void
    {
        $result = PermissionCheckResult::denied('core.setting.delete', '权限不足');

        $this->assertFalse($result->isAllowed());
        $this->assertTrue($result->isDenied());
        $this->assertSame('core.setting.delete', $result->getPermission());
        $this->assertSame('权限不足', $result->getReason());
    }

    /**
     * getMetadata 应返回构造时传入的 metadata
     */
    public function test_get_metadata_returns_constructor_value(): void
    {
        $meta  = ['source' => 'policy'];
        $result = PermissionCheckResult::allowed('core.plugin.enable', $meta);

        $this->assertSame($meta, $result->getMetadata());
    }

    /**
     * toArray 应返回稳定的关联数组结构
     */
    public function test_to_array_returns_expected_structure(): void
    {
        $result = PermissionCheckResult::denied('core.test.action', '拒绝原因', ['extra' => 'value']);

        $arr = $result->toArray();

        $this->assertArrayHasKey('permission', $arr);
        $this->assertArrayHasKey('allowed', $arr);
        $this->assertArrayHasKey('reason', $arr);
        $this->assertArrayHasKey('metadata', $arr);
        $this->assertSame('core.test.action', $arr['permission']);
        $this->assertFalse($arr['allowed']);
        $this->assertSame('拒绝原因', $arr['reason']);
        $this->assertSame(['extra' => 'value'], $arr['metadata']);
    }
}
