<?php

declare(strict_types=1);

use DBCore\Support\Contracts\ContextInterface;
use DBCore\Support\Contexts\AppContext;

/**
 * AppContext 单元测试
 *
 * 验证应用上下文值对象的构造、getter 行为与 toArray() 序列化结构。
 */

test('构造参数被正确保存', function (): void {
    $ctx = new AppContext(
        appName:     'DBShop',
        environment: 'testing',
        debug:       true,
        extra:       ['version' => '2.0.0'],
    );

    expect($ctx->getAppName())->toBe('DBShop')
        ->and($ctx->getEnvironment())->toBe('testing')
        ->and($ctx->isDebug())->toBeTrue()
        ->and($ctx->getExtra())->toBe(['version' => '2.0.0']);
});

test('可选参数使用默认值时行为正确', function (): void {
    $ctx = new AppContext('DBMall');

    expect($ctx->getAppName())->toBe('DBMall')
        ->and($ctx->getEnvironment())->toBe('production')
        ->and($ctx->isDebug())->toBeFalse()
        ->and($ctx->getExtra())->toBe([]);
});

test('toArray() 结构正确且包含所有字段', function (): void {
    $ctx = new AppContext('DBErp', 'local', true, ['key' => 'val']);

    expect($ctx->toArray())->toBe([
        'appName'     => 'DBErp',
        'environment' => 'local',
        'debug'       => true,
        'extra'       => ['key' => 'val'],
    ]);
});

test('AppContext 实现了 ContextInterface', function (): void {
    $ctx = new AppContext('App');

    expect($ctx)->toBeInstanceOf(ContextInterface::class);
});
