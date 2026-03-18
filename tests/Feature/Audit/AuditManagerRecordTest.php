<?php

declare(strict_types=1);

use DBCore\Audit\Contracts\AuditManagerInterface;
use DBCore\Audit\Data\AuditRecordData;

/**
 * AuditManager record / recordAction 功能测试
 *
 * 覆盖 record() 正常写入、recordAction() 生成标准记录、OperationResult 结构。
 */
beforeEach(function (): void {
    $this->runPackageMigrations();
});

test('record 正常写入返回 success', function (): void {
    $manager = $this->app->make(AuditManagerInterface::class);

    $record = new AuditRecordData(
        module:     'plugin',
        action:     'enable',
        targetType: 'Plugin',
        targetId:   'vendor/test',
        operator:   ['id' => 1],
        context:    [],
        metadata:   [],
        occurredAt: null,
    );

    $result = $manager->record($record);

    expect($result->isSuccess())->toBeTrue()
        ->and($result->getStatus())->toBe('success')
        ->and($result->getMessage())->toContain('已写入')
        ->and($result->getData())->toHaveKey('module')
        ->and($result->getData()['module'])->toBe('plugin');
});

test('recordAction 生成标准记录并写入', function (): void {
    $manager = $this->app->make(AuditManagerInterface::class);

    $result = $manager->recordAction(
        module:     'setting',
        action:     'update',
        targetType: 'Setting',
        targetId:   'general.site_name',
        operator:   ['id' => 2, 'type' => 'user'],
        context:    ['ip_address' => '192.168.1.1'],
        metadata:   ['old_values' => ['value' => 'old'], 'new_values' => ['value' => 'new']],
    );

    expect($result->isSuccess())->toBeTrue()
        ->and($result->getStatus())->toBe('success')
        ->and($result->getData())->toHaveKeys(['module', 'action', 'target_type', 'target_id'])
        ->and($result->getData()['module'])->toBe('setting')
        ->and($result->getData()['action'])->toBe('update')
        ->and($result->getData()['target_type'])->toBe('Setting')
        ->and($result->getData()['target_id'])->toBe('general.site_name');
});
