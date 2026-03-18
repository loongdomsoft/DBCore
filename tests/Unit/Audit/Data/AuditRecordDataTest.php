<?php

declare(strict_types=1);

use DBCore\Audit\Data\AuditRecordData;

/**
 * AuditRecordData 单元测试
 *
 * 覆盖构造、getter、toArray、fromArray。
 */
test('AuditRecordData 构造与 getter 正确', function (): void {
    $record = new AuditRecordData(
        module:     'plugin',
        action:     'enable',
        targetType: 'Plugin',
        targetId:   'vendor/foo',
        operator:   ['id' => 1, 'type' => 'user'],
        context:    ['ip_address' => '127.0.0.1'],
        metadata:   ['old_values' => ['status' => 'disabled']],
        occurredAt: '2026-03-18T10:00:00+00:00',
    );

    expect($record->getModule())->toBe('plugin')
        ->and($record->getAction())->toBe('enable')
        ->and($record->getTargetType())->toBe('Plugin')
        ->and($record->getTargetId())->toBe('vendor/foo')
        ->and($record->getOperator())->toBe(['id' => 1, 'type' => 'user'])
        ->and($record->getContext())->toBe(['ip_address' => '127.0.0.1'])
        ->and($record->getMetadata())->toBe(['old_values' => ['status' => 'disabled']])
        ->and($record->getOccurredAt())->toBe('2026-03-18T10:00:00+00:00');
});

test('AuditRecordData toArray 结构正确', function (): void {
    $record = new AuditRecordData(
        module:     'setting',
        action:     'update',
        targetType: null,
        targetId:   null,
        operator:   [],
        context:    [],
        metadata:   [],
        occurredAt: null,
    );

    $arr = $record->toArray();

    expect($arr)->toHaveKeys(['module', 'action', 'target_type', 'target_id', 'operator', 'context', 'metadata', 'occurred_at'])
        ->and($arr['module'])->toBe('setting')
        ->and($arr['action'])->toBe('update')
        ->and($arr['target_type'])->toBeNull()
        ->and($arr['target_id'])->toBeNull()
        ->and($arr['occurred_at'])->toBeNull();
});

test('AuditRecordData fromArray 可还原实例', function (): void {
    $data = [
        'module'       => 'plugin',
        'action'       => 'disable',
        'target_type'  => 'Plugin',
        'target_id'    => 'vendor/bar',
        'operator'     => ['id' => 2],
        'context'      => ['source' => 'web'],
        'metadata'     => ['extra' => 'value'],
        'occurred_at'  => '2026-03-18T12:00:00+00:00',
    ];

    $record = AuditRecordData::fromArray($data);

    expect($record->getModule())->toBe('plugin')
        ->and($record->getAction())->toBe('disable')
        ->and($record->getTargetType())->toBe('Plugin')
        ->and($record->getTargetId())->toBe('vendor/bar')
        ->and($record->getOperator())->toBe(['id' => 2])
        ->and($record->getContext())->toBe(['source' => 'web'])
        ->and($record->getMetadata())->toBe(['extra' => 'value'])
        ->and($record->getOccurredAt())->toBe('2026-03-18T12:00:00+00:00');
});
