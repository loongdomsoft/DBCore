<?php

declare(strict_types=1);

use DBCore\Admin\Contracts\AdminManagerInterface;
use DBCore\Admin\Contracts\AdminNavigationProviderInterface;
use DBCore\Admin\Contracts\AdminPageProviderInterface;
use DBCore\Admin\Data\AdminNavigationItem;
use DBCore\Admin\Data\AdminPageDefinition;

/**
 * AdminManager registerProvider 功能测试
 *
 * 覆盖 registerNavigationProvider、registerPageProvider、getNavigationItems、getPages。
 */
test('registerNavigationProvider 注册后 getNavigationItems 返回聚合结果', function (): void {
    $manager = $this->app->make(AdminManagerInterface::class);

    $provider = new class implements AdminNavigationProviderInterface {
        public function getNavigationItems(): array
        {
            return [
                new AdminNavigationItem('setting.general', '通用设置', 'heroicon-o-cog', 10),
                new AdminNavigationItem('audit.list', '审计日志', 'heroicon-o-document', 20),
            ];
        }
    };

    $manager->registerNavigationProvider($provider);

    $items = $manager->getNavigationItems();

    expect($items)->toHaveCount(2)
        ->and($items[0]->getKey())->toBe('setting.general')
        ->and($items[1]->getKey())->toBe('audit.list')
        ->and($items[0]->getSort())->toBeLessThan($items[1]->getSort());
});

test('registerPageProvider 注册后 getPages 返回聚合结果', function (): void {
    $manager = $this->app->make(AdminManagerInterface::class);

    $provider = new class implements AdminPageProviderInterface {
        public function getPages(): array
        {
            return [
                new AdminPageDefinition('setting.general', '通用设置', 'admin.settings.general'),
                new AdminPageDefinition('audit.list', '审计列表', 'admin.audit.list'),
            ];
        }
    };

    $manager->registerPageProvider($provider);

    $pages = $manager->getPages();

    expect($pages)->toHaveCount(2)
        ->and($pages[0]->getKey())->toBe('setting.general')
        ->and($pages[1]->getKey())->toBe('audit.list');
});

test('多个 Provider 聚合导航与页面', function (): void {
    $manager = $this->app->make(AdminManagerInterface::class);

    $navProviderA = new class implements AdminNavigationProviderInterface {
        public function getNavigationItems(): array
        {
            return [new AdminNavigationItem('a.item', 'A', null, 5)];
        }
    };

    $navProviderB = new class implements AdminNavigationProviderInterface {
        public function getNavigationItems(): array
        {
            return [new AdminNavigationItem('b.item', 'B', null, 15)];
        }
    };

    $manager->registerNavigationProvider($navProviderA);
    $manager->registerNavigationProvider($navProviderB);

    $items = $manager->getNavigationItems();

    expect($items)->toHaveCount(2)
        ->and($items[0]->getKey())->toBe('a.item')
        ->and($items[1]->getKey())->toBe('b.item');
});
