<?php

declare(strict_types=1);

use DBCore\Filesystem\Contracts\PathGeneratorInterface;
use DBCore\Filesystem\Support\DefaultPathGenerator;

/**
 * DefaultPathGenerator 单元测试
 */
test('forSystem 返回 storage 路径', function (): void {
    $generator = new DefaultPathGenerator(app());

    $path = $generator->forSystem();

    expect($path)->toBe(app()->storagePath());
});

test('forSystem 带子路径拼接正确', function (): void {
    $generator = new DefaultPathGenerator(app());

    $path = $generator->forSystem('logs/app.log');

    expect($path)->toContain('logs')
        ->and($path)->toContain('app.log');
});

test('forApp 返回 app 子目录路径', function (): void {
    $generator = new DefaultPathGenerator(app());

    $path = $generator->forApp('myapp', 'data.json');

    expect($path)->toContain('app')
        ->and($path)->toContain('myapp')
        ->and($path)->toContain('data.json');
});

test('forPlugin 返回插件目录路径', function (): void {
    $generator = new DefaultPathGenerator(app());

    $path = $generator->forPlugin('vendor/plugin-name', 'assets/logo.png');

    expect($path)->toContain('vendor')
        ->and($path)->toContain('plugin-name')
        ->and($path)->toContain('assets')
        ->and($path)->toContain('logo.png');
});
