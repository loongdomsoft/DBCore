<?php

declare(strict_types=1);

use DBCore\Setting\Contracts\SettingDefinitionProviderInterface;
use DBCore\Setting\Contracts\SettingRepositoryInterface;
use DBCore\Setting\Data\SettingDefinition;
use DBCore\Setting\Data\SettingGroup;
use DBCore\Setting\Managers\SettingManager;

/**
 * SettingManager set / has / forget 功能测试
 */

test('set 写入成功返回 success', function (): void {
    $manager = makeSetManager();

    $manager->registerProvider(new class implements SettingDefinitionProviderInterface {
        public function getGroups(): array
        {
            return [new SettingGroup('general', '通用设置')];
        }

        public function getDefinitions(): array
        {
            return [
                new SettingDefinition('general.site_name', 'general', '站点名称', 'string', 'DBCore'),
            ];
        }
    });

    $result = $manager->set('general.site_name', 'DBShop');

    expect($result->isSuccess())->toBeTrue()
        ->and($manager->get('general.site_name'))->toBe('DBShop');
});

test('set 传入 null 且不允许 nullable 时返回 failure', function (): void {
    $manager = makeSetManager();

    $manager->registerProvider(new class implements SettingDefinitionProviderInterface {
        public function getGroups(): array
        {
            return [new SettingGroup('general', '通用设置')];
        }

        public function getDefinitions(): array
        {
            return [
                new SettingDefinition('general.site_name', 'general', '站点名称', 'string', 'DBCore', [], false),
            ];
        }
    });

    $result = $manager->set('general.site_name', null);

    expect($result->isSuccess())->toBeFalse();
});

test('set 未定义 key 返回 failure', function (): void {
    $manager = makeSetManager();

    $result = $manager->set('missing.key', 'value');

    expect($result->isSuccess())->toBeFalse();
});

test('forget 已定义 key 删除成功', function (): void {
    $manager = makeSetManager();

    $manager->registerProvider(new class implements SettingDefinitionProviderInterface {
        public function getGroups(): array
        {
            return [new SettingGroup('general', '通用设置')];
        }

        public function getDefinitions(): array
        {
            return [
                new SettingDefinition('general.site_name', 'general', '站点名称', 'string', 'DBCore'),
            ];
        }
    });

    $manager->set('general.site_name', 'DBShop');

    $result = $manager->forget('general.site_name');

    expect($result->isSuccess())->toBeTrue()
        ->and($manager->has('general.site_name'))->toBeFalse();
});

test('forget 未定义 key 返回 skipped', function (): void {
    $manager = makeSetManager();

    $result = $manager->forget('missing.key');

    expect($result->getStatus())->toBe('skipped');
});

/**
 * 构造一个带内存 Repository 的 SettingManager
 */
function makeSetManager(): SettingManager
{
    return new SettingManager(new class implements SettingRepositoryInterface {
        /** @var array<string, mixed> */
        private array $store = [];

        public function get(string $key, array $scope = []): mixed
        {
            $scopeKey = $this->scopeKey($scope, $key);
            return $this->store[$scopeKey] ?? null;
        }

        public function set(string $key, mixed $value, array $scope = []): bool
        {
            $scopeKey = $this->scopeKey($scope, $key);
            $this->store[$scopeKey] = $value;
            return true;
        }

        public function has(string $key, array $scope = []): bool
        {
            $scopeKey = $this->scopeKey($scope, $key);
            return array_key_exists($scopeKey, $this->store);
        }

        public function forget(string $key, array $scope = []): bool
        {
            $scopeKey = $this->scopeKey($scope, $key);
            unset($this->store[$scopeKey]);
            return true;
        }

        /**
         * 生成 scope + key 的唯一存储键
         *
         * @param array<string, mixed> $scope
         */
        private function scopeKey(array $scope, string $key): string
        {
            ksort($scope);
            return json_encode($scope, JSON_UNESCAPED_UNICODE) . ':' . $key;
        }
    });
}
