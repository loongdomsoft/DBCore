<?php

declare(strict_types=1);

use DBCore\Audit\Enums\AuditActionType;

/**
 * AuditActionType 枚举单元测试
 *
 * 覆盖：module() / action() 分割、toRecordArgs() 展开结构。
 */
test('AuditActionType module() 正确提取模块标识', function (): void {
    expect(AuditActionType::PluginInstalled->module())->toBe('plugin')
        ->and(AuditActionType::SettingUpdated->module())->toBe('setting')
        ->and(AuditActionType::AdminLogin->module())->toBe('admin');
});

test('AuditActionType action() 正确提取操作标识', function (): void {
    expect(AuditActionType::PluginInstalled->action())->toBe('installed')
        ->and(AuditActionType::PluginDisabled->action())->toBe('disabled')
        ->and(AuditActionType::SettingDeleted->action())->toBe('deleted')
        ->and(AuditActionType::AdminUpdated->action())->toBe('updated');
});

test('AuditActionType value 格式为 module.action', function (): void {
    foreach (AuditActionType::cases() as $case) {
        // 所有平台动作必须包含一个 '.'
        expect($case->value)->toContain('.');
    }
});

test('AuditActionType toRecordArgs 展开结构正确', function (): void {
    $args = AuditActionType::PluginEnabled->toRecordArgs(
        targetType: 'Plugin',
        targetId:   'vendor/myplugin',
        operator:   ['id' => 1],
        context:    ['ip_address' => '127.0.0.1'],
        metadata:   ['version' => '1.0'],
    );

    expect($args)->toHaveKeys(['module', 'action', 'targetType', 'targetId', 'operator', 'context', 'metadata'])
        ->and($args['module'])->toBe('plugin')
        ->and($args['action'])->toBe('enabled')
        ->and($args['targetType'])->toBe('Plugin')
        ->and($args['targetId'])->toBe('vendor/myplugin')
        ->and($args['operator'])->toBe(['id' => 1])
        ->and($args['context'])->toBe(['ip_address' => '127.0.0.1'])
        ->and($args['metadata'])->toBe(['version' => '1.0']);
});

test('AuditActionType toRecordArgs 默认参数为空', function (): void {
    $args = AuditActionType::PluginUninstalled->toRecordArgs();

    expect($args['targetType'])->toBeNull()
        ->and($args['targetId'])->toBeNull()
        ->and($args['operator'])->toBe([])
        ->and($args['context'])->toBe([])
        ->and($args['metadata'])->toBe([]);
});
