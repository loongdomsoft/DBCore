<?php

declare(strict_types=1);

use DBCore\Admin\Data\AdminPageDefinition;

/**
 * AdminPageDefinition 单元测试
 *
 * 覆盖构造、getter、toArray。
 */
test('AdminPageDefinition 构造与 getter 正确', function (): void {
    $page = new AdminPageDefinition(
        key:       'setting.general',
        title:     '通用设置',
        route:     'admin.settings.general',
        component: 'SettingsGeneralPage',
        metadata:  ['group' => 'system'],
    );

    expect($page->getKey())->toBe('setting.general')
        ->and($page->getTitle())->toBe('通用设置')
        ->and($page->getRoute())->toBe('admin.settings.general')
        ->and($page->getComponent())->toBe('SettingsGeneralPage')
        ->and($page->getMetadata())->toBe(['group' => 'system']);
});

test('AdminPageDefinition 默认值正确', function (): void {
    $page = new AdminPageDefinition('audit.list', '审计列表', 'admin.audit.list');

    expect($page->getComponent())->toBeNull()
        ->and($page->getMetadata())->toBeEmpty();
});

test('AdminPageDefinition toArray 结构正确', function (): void {
    $page = new AdminPageDefinition('plugin.list', '插件管理', 'admin.plugins');

    $arr = $page->toArray();

    expect($arr)->toHaveKeys(['key', 'title', 'route', 'component', 'metadata'])
        ->and($arr['key'])->toBe('plugin.list')
        ->and($arr['title'])->toBe('插件管理')
        ->and($arr['route'])->toBe('admin.plugins')
        ->and($arr['component'])->toBeNull();
});
