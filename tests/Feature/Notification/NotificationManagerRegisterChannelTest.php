<?php

declare(strict_types=1);

use DBCore\Notification\Contracts\NotificationChannelInterface;
use DBCore\Notification\Contracts\NotificationManagerInterface;
use DBCore\Notification\Data\NotificationMessage;
use DBCore\Notification\Channels\ArrayNotificationChannel;

/**
 * NotificationManager registerChannel 功能测试
 *
 * 覆盖 registerChannel、channel 获取、自定义渠道发送。
 */
test('registerChannel 注册后可通过 channel 获取', function (): void {
    $manager = $this->app->make(NotificationManagerInterface::class);

    $customChannel = new class implements NotificationChannelInterface {
        public function send(NotificationMessage $message): bool
        {
            return true;
        }

        public function name(): string
        {
            return 'custom';
        }
    };

    $manager->registerChannel($customChannel);

    expect($manager->channel('custom'))->toBe($customChannel);
});

test('registerChannel 覆盖同名渠道', function (): void {
    $manager = $this->app->make(NotificationManagerInterface::class);

    $channelA = new class implements NotificationChannelInterface {
        public function send(NotificationMessage $message): bool
        {
            return true;
        }

        public function name(): string
        {
            return 'overwrite';
        }
    };

    $channelB = new class implements NotificationChannelInterface {
        public function send(NotificationMessage $message): bool
        {
            return true;
        }

        public function name(): string
        {
            return 'overwrite';
        }
    };

    $manager->registerChannel($channelA);
    $manager->registerChannel($channelB);

    expect($manager->channel('overwrite'))->toBe($channelB);
});

test('通过自定义渠道发送成功', function (): void {
    $manager = $this->app->make(NotificationManagerInterface::class);

    $customChannel = new ArrayNotificationChannel();
    // 注册为 test_custom，与默认 array 区分
    $manager->registerChannel($customChannel);

    // 先清空，再发送到 array 渠道（ArrayNotificationChannel 的 name 为 array）
    $customChannel->clear();
    $message = new NotificationMessage('custom.code', 'array');
    $result  = $manager->send($message);

    expect($result->isSuccess())->toBeTrue();

    // array 渠道与 customChannel 是同一实例（被覆盖），验证收到消息
    $channel = $manager->channel('array');
    expect($channel)->toBeInstanceOf(ArrayNotificationChannel::class);
    $messages = $channel->getMessages();
    expect($messages)->toHaveCount(1)
        ->and($messages[0]->getCode())->toBe('custom.code');
});
