<?php

declare(strict_types=1);

use DBCore\Plugin\Enums\PluginStatus;
use DBCore\Plugin\PluginManifest;

/**
 * PluginManifest 单元测试
 *
 * 验证插件清单数据对象的构造、fromArray、toArray 与状态派生行为。
 * PluginManifest 为仓库已有文件，本测试仅补充第三阶段关注的核心断言。
 */

test('构造参数被正确保存', function (): void {
    $manifest = new PluginManifest(
        identifier:   'vendor/my-plugin',
        name:         '我的插件',
        version:      '1.0.0',
        description:  '测试插件',
        author:       'DBCore',
        entryClass:   'MyPlugin\\MyPluginProvider',
        dependencies: ['vendor/dep-a'],
        status:       PluginStatus::Installed,
        extra:        ['min_core' => '3.0.0'],
    );

    expect($manifest->identifier)->toBe('vendor/my-plugin')
        ->and($manifest->name)->toBe('我的插件')
        ->and($manifest->version)->toBe('1.0.0')
        ->and($manifest->description)->toBe('测试插件')
        ->and($manifest->author)->toBe('DBCore')
        ->and($manifest->entryClass)->toBe('MyPlugin\\MyPluginProvider')
        ->and($manifest->dependencies)->toBe(['vendor/dep-a'])
        ->and($manifest->status)->toBe(PluginStatus::Installed)
        ->and($manifest->extra)->toBe(['min_core' => '3.0.0']);
});

test('isActive() 仅 Enabled 状态返回 true', function (): void {
    $enabled  = new PluginManifest('p', 'P', '1.0.0', '', '', '', [], PluginStatus::Enabled);
    $disabled = new PluginManifest('p', 'P', '1.0.0', '', '', '', [], PluginStatus::Disabled);

    expect($enabled->isActive())->toBeTrue()
        ->and($disabled->isActive())->toBeFalse();
});

test('hasDependencies() 有依赖时返回 true', function (): void {
    $withDep    = new PluginManifest('p', 'P', '1.0.0', '', '', '', ['vendor/dep']);
    $withoutDep = new PluginManifest('p', 'P', '1.0.0', '', '', '');

    expect($withDep->hasDependencies())->toBeTrue()
        ->and($withoutDep->hasDependencies())->toBeFalse();
});

test('withStatus() 派生新实例，原实例不变', function (): void {
    $original = new PluginManifest('p', 'P', '1.0.0', '', '', '', [], PluginStatus::Installed);
    $derived  = $original->withStatus(PluginStatus::Enabled);

    expect($original->status)->toBe(PluginStatus::Installed);
    expect($derived->status)->toBe(PluginStatus::Enabled);
    expect($derived->identifier)->toBe('p');
});

test('fromArray() 正确构建实例', function (): void {
    $manifest = PluginManifest::fromArray([
        'identifier'   => 'vendor/plugin',
        'name'         => '插件名',
        'version'      => '2.0.0',
        'description'  => '描述',
        'author'       => '作者',
        'entry_class'  => 'Entry\\Class',
        'dependencies' => ['vendor/core'],
        'status'       => 'enabled',
        'extra'        => [],
    ]);

    expect($manifest->identifier)->toBe('vendor/plugin')
        ->and($manifest->version)->toBe('2.0.0')
        ->and($manifest->status)->toBe(PluginStatus::Enabled)
        ->and($manifest->dependencies)->toBe(['vendor/core']);
});

test('toArray() 输出结构正确', function (): void {
    $manifest = new PluginManifest(
        identifier:   'vendor/plugin',
        name:         '插件',
        version:      '1.0.0',
        description:  '',
        author:       '',
        entryClass:   'Entry',
        dependencies: [],
        status:       PluginStatus::Installed,
        extra:        [],
    );

    expect($manifest->toArray())->toBe([
        'identifier'   => 'vendor/plugin',
        'name'         => '插件',
        'version'      => '1.0.0',
        'description'  => '',
        'author'       => '',
        'entry_class'  => 'Entry',
        'dependencies' => [],
        'status'       => 'installed',
        'extra'        => [],
    ]);
});
