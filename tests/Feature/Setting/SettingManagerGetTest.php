<?php

declare(strict_types=1);

use DBCore\Setting\Contracts\SettingDefinitionProviderInterface;
use DBCore\Setting\Contracts\SettingRepositoryInterface;
use DBCore\Setting\Data\SettingDefinition;
use DBCore\Setting\Data\SettingGroup;
use DBCore\Setting\Managers\SettingManager;

/**
 * SettingManager get 功能测试
 */

test('get 在未存储时回退 definition 默认值', function (): void {
    $manager = makeGetManager();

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

    expect($manager->get('general.site_name'))->toBe('DBCore');
});

test('get 在已存储时返回存储值', function (): void {
    $manager = makeGetManager();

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

    expect($manager->get('general.site_name'))->toBe('DBShop');
});

test('get 支持类型转换', function (): void {
    $manager = makeGetManager();

    $manager->registerProvider(new class implements SettingDefinitionProviderInterface {
        public function getGroups(): array
        {
            return [new SettingGroup('general', '通用设置')];
        }

        public function getDefinitions(): array
        {
            return [
                new SettingDefinition('general.enabled', 'general', '是否启用', 'boolean', false),
                new SettingDefinition('general.count', 'general', '数量', 'integer', 0),
                new SettingDefinition('general.title', 'general', '标题', 'string', 'DBCore'),
            ];
        }
    });

    $manager->set('general.enabled', '1');
    $manager->set('general.count', '12');
    $manager->set('general.title', 123);

    expect($manager->get('general.enabled'))->toBeTrue()
        ->and($manager->get('general.count'))->toBe(12)
        ->and($manager->get('general.title'))->toBe('123');
});

test('get 未定义 key 返回调用方默认值', function (): void {
    $manager = makeGetManager();

    expect($manager->get('missing.key', 'fallback'))->toBe('fallback');
});

/**
 * 构造一个带内存 Repository 的 SettingManager
 */
function makeGetManager(): SettingManager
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
