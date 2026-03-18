<?php

declare(strict_types=1);

use DBCore\Plugin\Data\PluginState;
use DBCore\Plugin\Enums\PluginStatus;

/**
 * PluginState 单元测试
 *
 * 验证 DBCore\Plugin\Data\PluginState 的构造、状态判断、
 * withStatus 派生、fromArray 工厂及 toArray 序列化行为。
 *
 * 注意：status 字段为 string 类型，使用 PluginStatus 枚举的 value
 * 作为推荐值（如 'installed'、'enabled'），但不强制类型约束。
 *
 * 状态判断约定（与实现保持一致）：
 * - isInstalled()：仅 installed / enabled 返回 true
 * - isEnabled()：仅 enabled 返回 true
 */

test('构造参数被正确保存', function (): void {
    $state = new PluginState(
        name:        'vendor/my-plugin',
        status:      'installed',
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

test('isInstalled() installed 状态返回 true', function (): void {
    expect((new PluginState('p', 'installed'))->isInstalled())->toBeTrue();
});

test('isInstalled() enabled 状态返回 true', function (): void {
    // 已启用仍视为安装过
    expect((new PluginState('p', 'enabled'))->isInstalled())->toBeTrue();
});

test('isInstalled() disabled 状态返回 false', function (): void {
    // disabled 不在允许范围内，isInstalled() 返回 false
    expect((new PluginState('p', 'disabled'))->isInstalled())->toBeFalse();
});

test('isInstalled() uninstalled / discovered 状态返回 false', function (): void {
    expect((new PluginState('p', 'uninstalled'))->isInstalled())->toBeFalse()
        ->and((new PluginState('p', 'discovered'))->isInstalled())->toBeFalse();
});

test('isEnabled() 只有 enabled 状态返回 true', function (): void {
    expect((new PluginState('p', 'enabled'))->isEnabled())->toBeTrue()
        ->and((new PluginState('p', 'installed'))->isEnabled())->toBeFalse()
        ->and((new PluginState('p', 'disabled'))->isEnabled())->toBeFalse();
});

test('withStatus() 派生新实例，原实例不变', function (): void {
    $original = new PluginState('vendor/plugin', 'installed', '1.0.0');
    $derived  = $original->withStatus('enabled');

    // 原实例保持不变
    expect($original->getStatus())->toBe('installed');
    // 派生实例携带新状态
    expect($derived->getStatus())->toBe('enabled');
    expect($derived->getName())->toBe('vendor/plugin');
    expect($derived->getVersion())->toBe('1.0.0');
});

test('withStatus() 接受 PluginStatus enum 的 value 字符串', function (): void {
    $state   = new PluginState('p', 'installed');
    $derived = $state->withStatus(PluginStatus::Enabled->value);

    expect($derived->getStatus())->toBe('enabled');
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

test('fromArray() status 字段缺失时默认为 installed', function (): void {
    // $data['status'] 不存在时，fallback 为 'installed'
    $state = PluginState::fromArray(['name' => 'p']);

    expect($state->getStatus())->toBe('installed');
});

test('toArray() 输出结构字段名与顺序保持稳定', function (): void {
    $state = new PluginState(
        name:        'vendor/plugin',
        status:      'enabled',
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
