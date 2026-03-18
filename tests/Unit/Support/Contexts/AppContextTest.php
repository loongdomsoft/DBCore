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
        name:    'DBShop',
        env:     'testing',
        debug:   true,
        locale:  'zh_CN',
        version: '2.0.0',
    );

    expect($ctx->name())->toBe('DBShop')
        ->and($ctx->env())->toBe('testing')
        ->and($ctx->isDebug())->toBeTrue()
        ->and($ctx->locale())->toBe('zh_CN')
        ->and($ctx->version())->toBe('2.0.0');
});

test('默认参数下环境判断方法正确', function (): void {
    $prod = new AppContext('App', 'production', false, 'en', '1.0.0');
    $local = new AppContext('App', 'local', true, 'zh_CN', '1.0.0');
    $test = new AppContext('App', 'testing', false, 'zh_CN', '1.0.0');

    expect($prod->isProduction())->toBeTrue()
        ->and($prod->isLocal())->toBeFalse()
        ->and($local->isLocal())->toBeTrue()
        ->and($test->isTesting())->toBeTrue();
});

test('toArray() 结构正确且包含所有字段', function (): void {
    $ctx = new AppContext('DBMall', 'local', true, 'zh_CN', '3.0.0');

    expect($ctx->toArray())->toBe([
        'name'    => 'DBMall',
        'env'     => 'local',
        'debug'   => true,
        'locale'  => 'zh_CN',
        'version' => '3.0.0',
    ]);
});

test('AppContext 实现了 ContextInterface', function (): void {
    $ctx = new AppContext('App', 'testing', false, 'zh_CN', '1.0.0');

    expect($ctx)->toBeInstanceOf(ContextInterface::class);
});
