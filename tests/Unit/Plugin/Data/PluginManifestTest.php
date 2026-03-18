<?php

declare(strict_types=1);

use DBCore\Plugin\Data\PluginManifest;

/**
 * PluginManifest Data 层单元测试
 *
 * 验证 DBCore\Plugin\Data\PluginManifest 的构造、getter、
 * fromArray 工厂及 toArray 序列化行为。
 *
 * 测试边界：
 * - 仅覆盖数据对象本身，不涉及 Manager 或持久化层
 * - toArray 结构与文档约定保持一致，字段名冻结
 */

test('构造参数被正确保存并可通过 getter 取出', function (): void {
    $manifest = new PluginManifest(
        name:         'vendor/my-plugin',
        version:      '2.0.0',
        description:  '测试插件',
        dependencies: ['vendor/dep-a'],
        providers:    ['MyPlugin\\MyPluginProvider'],
        metadata:     ['min_core' => '3.0.0'],
    );

    expect($manifest->getName())->toBe('vendor/my-plugin')
        ->and($manifest->getVersion())->toBe('2.0.0')
        ->and($manifest->getDescription())->toBe('测试插件')
        ->and($manifest->getDependencies())->toBe(['vendor/dep-a'])
        ->and($manifest->getProviders())->toBe(['MyPlugin\\MyPluginProvider'])
        ->and($manifest->getMetadata())->toBe(['min_core' => '3.0.0']);
});

test('未传可选参数时使用默认值', function (): void {
    $manifest = new PluginManifest(name: 'vendor/plugin');

    expect($manifest->getVersion())->toBe('1.0.0')
        ->and($manifest->getDescription())->toBe('')
        ->and($manifest->getDependencies())->toBe([])
        ->and($manifest->getProviders())->toBe([])
        ->and($manifest->getMetadata())->toBe([]);
});

test('hasDependencies() 有依赖时返回 true，无依赖返回 false', function (): void {
    $withDep    = new PluginManifest('vendor/plugin', '1.0.0', '', ['vendor/dep']);
    $withoutDep = new PluginManifest('vendor/plugin');

    expect($withDep->hasDependencies())->toBeTrue()
        ->and($withoutDep->hasDependencies())->toBeFalse();
});

test('fromArray() 正确构建实例', function (): void {
    $manifest = PluginManifest::fromArray([
        'name'         => 'vendor/plugin',
        'version'      => '2.0.0',
        'description'  => '描述',
        'dependencies' => ['vendor/core'],
        'providers'    => ['Provider\\Class'],
        'metadata'     => ['key' => 'value'],
    ]);

    expect($manifest->getName())->toBe('vendor/plugin')
        ->and($manifest->getVersion())->toBe('2.0.0')
        ->and($manifest->getDescription())->toBe('描述')
        ->and($manifest->getDependencies())->toBe(['vendor/core'])
        ->and($manifest->getProviders())->toBe(['Provider\\Class'])
        ->and($manifest->getMetadata())->toBe(['key' => 'value']);
});

test('fromArray() 字段缺失时使用默认值', function (): void {
    $manifest = PluginManifest::fromArray(['name' => 'vendor/plugin']);

    expect($manifest->getVersion())->toBe('1.0.0')
        ->and($manifest->getDescription())->toBe('')
        ->and($manifest->getDependencies())->toBe([])
        ->and($manifest->getProviders())->toBe([])
        ->and($manifest->getMetadata())->toBe([]);
});

test('toArray() 输出结构字段名与顺序保持稳定', function (): void {
    $manifest = new PluginManifest(
        name:         'vendor/plugin',
        version:      '1.0.0',
        description:  '描述',
        dependencies: ['vendor/dep'],
        providers:    ['Provider\\Class'],
        metadata:     ['min_core' => '3.0.0'],
    );

    expect($manifest->toArray())->toBe([
        'name'         => 'vendor/plugin',
        'version'      => '1.0.0',
        'description'  => '描述',
        'dependencies' => ['vendor/dep'],
        'providers'    => ['Provider\\Class'],
        'metadata'     => ['min_core' => '3.0.0'],
    ]);
});
