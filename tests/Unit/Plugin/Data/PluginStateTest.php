<?php

declare(strict_types=1);

use DBCore\Plugin\Data\PluginState;
use DBCore\Plugin\Enums\PluginStatus;

/**
 * PluginState 单元测试
 *
 * 验证插件状态数据对象的构造、状态判断、fromArray 与 toArray 行为。
 */

test('构造参数被正确保存', function (): void {
    $state = new PluginState(
        name:        'vendor/my-plugin',
        status:      PluginStatus::Installed,
        version:     '1.0.0',
        installedAt: '2026-03-18T00:00:00+00:00',
        enabledAt:   null,
        extra:       ['note' => 'test'],
    );

    expect($state->getName())->toBe('vendor/my-plugin')
        ->and($state->getStatus())->toBe('installed')
        ->and($state->getVersion())->toBe('1.0.0')
        ->and($state->getInstalledAt())->toBe('2026-03-18T00:00:00+00:00')
        ->and($state->getEnabledAt())->toBeNull()
        ->and($state->getExtra())->toBe(['note' => 'test']);
});

test('isInstalled() 覆盖 Installed / Enabled / Disabled 状态', function (): void {
    expect((new PluginState('p', PluginStatus::Installed))->isInstalled())->toBeTrue()
        ->and((new PluginState('p', PluginStatus::Enabled))->isInstalled())->toBeTrue()
        ->and((new PluginState('p', PluginStatus::Disabled))->isInstalled())->toBeTrue()
        ->and((new PluginState('p', PluginStatus::Uninstalled))->isInstalled())->toBeFalse()
        ->and((new PluginState('p', PluginStatus::Discovered))->isInstalled())->toBeFalse();
});

test('isEnabled() 只有 Enabled 状态返回 true', function (): void {
    expect((new PluginState('p', PluginStatus::Enabled))->isEnabled())->toBeTrue()
        ->and((new PluginState('p', PluginStatus::Installed))->isEnabled())->toBeFalse()
        ->and((new PluginState('p', PluginStatus::Disabled))->isEnabled())->toBeFalse();
});

test('withStatus() 派生新实例，原实例不变', function (): void {
    $original = new PluginState('vendor/plugin', PluginStatus::Installed, '1.0.0');
    $derived  = $original->withStatus(PluginStatus::Enabled);

    // 原实例保持不变
    expect($original->getStatus())->toBe('installed');
    // 派生实例携带新状态
    expect($derived->getStatus())->toBe('enabled');
    expect($derived->getName())->toBe('vendor/plugin');
    expect($derived->getVersion())->toBe('1.0.0');
});

test('fromArray() 正确构建实例', function (): void {
    $state = PluginState::fromArray([
        'name'         => 'vendor/plugin',
        'status'       => 'disabled',
        'version'      => '2.0.0',
        'installed_at' => '2026-01-01T00:00:00+00:00',
        'enabled_at'   => null,
        'extra'        => [],
    ]);

    expect($state->getName())->toBe('vendor/plugin')
        ->and($state->getStatus())->toBe('disabled')
        ->and($state->getVersion())->toBe('2.0.0');
});

test('fromArray() 无效 status 时默认为 Installed', function (): void {
    $state = PluginState::fromArray(['name' => 'p', 'status' => 'invalid_value']);

    expect($state->getStatus())->toBe('installed');
});

test('toArray() 输出结构正确', function (): void {
    $state = new PluginState(
        name:        'vendor/plugin',
        status:      PluginStatus::Enabled,
        version:     '1.0.0',
        installedAt: '2026-03-18T00:00:00+00:00',
        enabledAt:   '2026-03-18T01:00:00+00:00',
        extra:       ['foo' => 'bar'],
    );

    expect($state->toArray())->toBe([
        'name'         => 'vendor/plugin',
        'status'       => 'enabled',
        'version'      => '1.0.0',
        'installed_at' => '2026-03-18T00:00:00+00:00',
        'enabled_at'   => '2026-03-18T01:00:00+00:00',
        'extra'        => ['foo' => 'bar'],
    ]);
});
