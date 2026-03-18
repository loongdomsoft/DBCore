<?php

declare(strict_types=1);

use DBCore\Notification\Contracts\NotificationManagerInterface;
use DBCore\Notification\Data\NotificationMessage;
use DBCore\Notification\Channels\ArrayNotificationChannel;

/**
 * NotificationManager send 功能测试
 *
 * 覆盖 send 正常发送、OperationResult 结构、未注册渠道返回 failure。
 */
test('send 通过 array 渠道发送成功', function (): void {
    $manager = $this->app->make(NotificationManagerInterface::class);

    $message = new NotificationMessage(
        code:       'core.plugin.enabled',
        channel:    'array',
        recipients: [],
        subject:    '插件已启用',
        content:    '测试内容',
        data:       [],
        metadata:   [],
    );

    $result = $manager->send($message);

    expect($result->isSuccess())->toBeTrue()
        ->and($result->getStatus())->toBe('success')
        ->and($result->getMessage())->toContain('已发送')
        ->and($result->getData())->toHaveKey('code')
        ->and($result->getData()['code'])->toBe('core.plugin.enabled');
});

test('send 未注册渠道返回 failure', function (): void {
    $manager = $this->app->make(NotificationManagerInterface::class);

    $message = new NotificationMessage(
        code:    'test.code',
        channel: 'nonexistent_channel',
    );

    $result = $manager->send($message);

    expect($result->isSuccess())->toBeFalse()
        ->and($result->getStatus())->toBe('failure')
        ->and($result->getMessage())->toContain('未注册');
});

test('ArrayNotificationChannel 收到消息', function (): void {
    $manager = $this->app->make(NotificationManagerInterface::class);
    $channel = $manager->channel('array');

    expect($channel)->toBeInstanceOf(ArrayNotificationChannel::class);

    $message = new NotificationMessage('test.code', 'array', [], '主题', '内容');
    $manager->send($message);

    $messages = $channel->getMessages();
    expect($messages)->toHaveCount(1)
        ->and($messages[0]->getCode())->toBe('test.code')
        ->and($messages[0]->getSubject())->toBe('主题');
});
