<?php

declare(strict_types=1);

use DBCore\Setting\Data\SettingGroup;

/**
 * SettingGroup 单元测试
 *
 * 覆盖构造、getter 以及 toArray() 的结构输出。
 */

test('SettingGroup 构造参数被正确保存', function (): void {
    $group = new SettingGroup(
        code:        'general',
        name:        '通用设置',
        description: '平台基础设置',
        sort:        10,
        scope:       ['type' => 'system'],
        metadata:    ['icon' => 'heroicon-o-cog'],
    );

    expect($group->getCode())->toBe('general')
        ->and($group->getName())->toBe('通用设置')
        ->and($group->getDescription())->toBe('平台基础设置')
        ->and($group->getSort())->toBe(10)
        ->and($group->getScope())->toBe(['type' => 'system'])
        ->and($group->getMetadata())->toBe(['icon' => 'heroicon-o-cog']);
});

test('SettingGroup toArray 输出结构正确', function (): void {
    $group = new SettingGroup(
        code:        'mail',
        name:        '邮件设置',
        description: '系统邮件发送相关配置',
        sort:        5,
        scope:       ['type' => 'app', 'app' => 'dbmall'],
        metadata:    ['color' => '#FF9900'],
    );

    expect($group->toArray())->toBe([
        'code'        => 'mail',
        'name'        => '邮件设置',
        'description' => '系统邮件发送相关配置',
        'sort'        => 5,
        'scope'       => ['type' => 'app', 'app' => 'dbmall'],
        'metadata'    => ['color' => '#FF9900'],
    ]);
});
