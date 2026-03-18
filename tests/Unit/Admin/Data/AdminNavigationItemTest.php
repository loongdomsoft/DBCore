<?php

declare(strict_types=1);

use DBCore\Admin\Data\AdminNavigationItem;

/**
 * AdminNavigationItem 单元测试
 *
 * 覆盖构造、getter、toArray。
 */
test('AdminNavigationItem 构造与 getter 正确', function (): void {
    $item = new AdminNavigationItem(
        key:      'setting.general',
        label:    '通用设置',
        icon:     'heroicon-o-cog',
        sort:     10,
        group:    'system',
        url:      '/admin/settings/general',
        metadata: ['permission' => 'settings.view'],
    );

    expect($item->getKey())->toBe('setting.general')
        ->and($item->getLabel())->toBe('通用设置')
        ->and($item->getIcon())->toBe('heroicon-o-cog')
        ->and($item->getSort())->toBe(10)
        ->and($item->getGroup())->toBe('system')
        ->and($item->getUrl())->toBe('/admin/settings/general')
        ->and($item->getMetadata())->toBe(['permission' => 'settings.view']);
});

test('AdminNavigationItem 默认值正确', function (): void {
    $item = new AdminNavigationItem('audit.list', '审计日志');

    expect($item->getIcon())->toBeNull()
        ->and($item->getSort())->toBe(0)
        ->and($item->getGroup())->toBeNull()
        ->and($item->getUrl())->toBeNull()
        ->and($item->getMetadata())->toBeEmpty();
});

test('AdminNavigationItem toArray 结构正确', function (): void {
    $item = new AdminNavigationItem('plugin.list', '插件管理', 'heroicon-o-puzzle', 20);

    $arr = $item->toArray();

    expect($arr)->toHaveKeys(['key', 'label', 'icon', 'sort', 'group', 'url', 'metadata'])
        ->and($arr['key'])->toBe('plugin.list')
        ->and($arr['label'])->toBe('插件管理')
        ->and($arr['icon'])->toBe('heroicon-o-puzzle')
        ->and($arr['sort'])->toBe(20);
});
