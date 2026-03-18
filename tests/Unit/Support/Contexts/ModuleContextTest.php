<?php

declare(strict_types=1);

use DBCore\Support\Contracts\ContextInterface;
use DBCore\Support\Contexts\ModuleContext;

/**
 * ModuleContext 单元测试
 *
 * 验证模块调用上下文值对象的构造、getter 行为与 toArray() 序列化结构。
 */

test('构造参数被正确保存', function (): void {
    $ctx = new ModuleContext(
        module:   'plugin',
        source:   'admin',
        operator: ['id' => 1, 'name' => '管理员', 'type' => 'user'],
        extra:    ['request_id' => 'abc-123'],
    );

    expect($ctx->getModule())->toBe('plugin')
        ->and($ctx->getSource())->toBe('admin')
        ->and($ctx->getOperator())->toBe(['id' => 1, 'name' => '管理员', 'type' => 'user'])
        ->and($ctx->getExtra())->toBe(['request_id' => 'abc-123']);
});

test('可选参数使用默认值时行为正确', function (): void {
    $ctx = new ModuleContext('setting');

    expect($ctx->getModule())->toBe('setting')
        ->and($ctx->getSource())->toBeNull()
        ->and($ctx->getOperator())->toBe([])
        ->and($ctx->getExtra())->toBe([]);
});

test('toArray() 结构正确且包含所有字段', function (): void {
    $ctx = new ModuleContext(
        module:   'audit',
        source:   'console',
        operator: ['id' => 42],
        extra:    ['env' => 'testing'],
    );

    expect($ctx->toArray())->toBe([
        'module'   => 'audit',
        'source'   => 'console',
        'operator' => ['id' => 42],
        'extra'    => ['env' => 'testing'],
    ]);
});

test('source 为 null 时 toArray() 正确序列化', function (): void {
    $ctx = new ModuleContext('plugin');

    expect($ctx->toArray())->toMatchArray([
        'module' => 'plugin',
        'source' => null,
    ]);
});

test('ModuleContext 实现了 ContextInterface', function (): void {
    $ctx = new ModuleContext('plugin');

    expect($ctx)->toBeInstanceOf(ContextInterface::class);
});
