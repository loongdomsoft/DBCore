<?php

declare(strict_types=1);

use DBCore\Notification\Data\NotificationMessage;

/**
 * NotificationMessage 单元测试
 *
 * 覆盖构造、getter、toArray。
 */
test('NotificationMessage 构造与 getter 正确', function (): void {
    $msg = new NotificationMessage(
        code:       'core.plugin.enabled',
        channel:    'database',
        recipients: [['id' => 1, 'type' => 'user']],
        subject:    '插件已启用',
        content:    '插件 vendor/foo 已成功启用。',
        data:       ['plugin' => 'vendor/foo'],
        metadata:   ['source' => 'admin'],
    );

    expect($msg->getCode())->toBe('core.plugin.enabled')
        ->and($msg->getChannel())->toBe('database')
        ->and($msg->getRecipients())->toBe([['id' => 1, 'type' => 'user']])
        ->and($msg->getSubject())->toBe('插件已启用')
        ->and($msg->getContent())->toBe('插件 vendor/foo 已成功启用。')
        ->and($msg->getData())->toBe(['plugin' => 'vendor/foo'])
        ->and($msg->getMetadata())->toBe(['source' => 'admin']);
});

test('NotificationMessage 默认值正确', function (): void {
    $msg = new NotificationMessage('core.setting.updated', 'database');

    expect($msg->getRecipients())->toBeEmpty()
        ->and($msg->getSubject())->toBe('')
        ->and($msg->getContent())->toBe('')
        ->and($msg->getData())->toBeEmpty()
        ->and($msg->getMetadata())->toBeEmpty();
});

test('NotificationMessage toArray 结构正确', function (): void {
    $msg = new NotificationMessage(
        code:    'test.code',
        channel: 'array',
        data:    ['key' => 'value'],
    );

    $arr = $msg->toArray();

    expect($arr)->toHaveKeys(['code', 'channel', 'recipients', 'subject', 'content', 'data', 'metadata'])
        ->and($arr['code'])->toBe('test.code')
        ->and($arr['channel'])->toBe('array')
        ->and($arr['recipients'])->toBeEmpty()
        ->and($arr['data'])->toBe(['key' => 'value']);
});
