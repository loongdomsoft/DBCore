<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Tests\Unit\Support;

use Loongdomsoft\DBCore\Support\Context\RequestContext;
use Loongdomsoft\DBCore\Tests\TestCase;

/**
 * RequestContext 单元测试
 */
class RequestContextTest extends TestCase
{
    private RequestContext $context;

    protected function setUp(): void
    {
        parent::setUp();
        $this->context = new RequestContext();
    }

    public function test_can_set_and_get_value(): void
    {
        $this->context->set('user_id', 42);
        $this->assertSame(42, $this->context->get('user_id'));
    }

    public function test_get_returns_default_when_key_missing(): void
    {
        $result = $this->context->get('missing_key', 'default');
        $this->assertSame('default', $result);
    }

    public function test_has_returns_true_for_existing_key(): void
    {
        $this->context->set('key', 'value');
        $this->assertTrue($this->context->has('key'));
    }

    public function test_has_returns_false_for_missing_key(): void
    {
        $this->assertFalse($this->context->has('nonexistent'));
    }

    public function test_forget_removes_key(): void
    {
        $this->context->set('temp', 'data');
        $this->context->forget('temp');
        $this->assertFalse($this->context->has('temp'));
    }

    public function test_all_returns_all_data(): void
    {
        $this->context->set('a', 1);
        $this->context->set('b', 2);
        $this->assertSame(['a' => 1, 'b' => 2], $this->context->all());
    }

    public function test_flush_clears_all_data(): void
    {
        $this->context->set('a', 1);
        $this->context->flush();
        $this->assertSame([], $this->context->all());
    }

    public function test_set_returns_fluent_instance(): void
    {
        $result = $this->context->set('key', 'value');
        $this->assertSame($this->context, $result);
    }
}
