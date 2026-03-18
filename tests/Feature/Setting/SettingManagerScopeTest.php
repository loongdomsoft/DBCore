<?php

declare(strict_types=1);

use DBCore\Setting\Contracts\SettingDefinitionProviderInterface;
use DBCore\Setting\Contracts\SettingRepositoryInterface;
use DBCore\Setting\Contracts\SettingScopeResolverInterface;
use DBCore\Setting\Data\SettingDefinition;
use DBCore\Setting\Data\SettingGroup;
use DBCore\Setting\Managers\SettingManager;

/**
 * SettingManager scope 功能测试
 */

test('resolveScope 默认回退为 system', function (): void {
    $manager = makeScopeManager();

    expect($manager->resolveScope())->toBe(['type' => 'system']);
});

test('不同 scope 下同一 key 隔离存储', function (): void {
    $manager = makeScopeManager();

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

    $manager->set('general.site_name', 'SystemValue', ['type' => 'system']);
    $manager->set('general.site_name', 'DBShopValue', ['type' => 'app', 'app' => 'dbshop']);
    $manager->set('general.site_name', 'PluginValue', ['type' => 'plugin', 'plugin' => 'demo-plugin']);

    expect($manager->get('general.site_name', null, ['type' => 'system']))->toBe('SystemValue')
        ->and($manager->get('general.site_name', null, ['type' => 'app', 'app' => 'dbshop']))->toBe('DBShopValue')
        ->and($manager->get('general.site_name', null, ['type' => 'plugin', 'plugin' => 'demo-plugin']))->toBe('PluginValue');
});

test('resolveScope 可委托给外部 Resolver', function (): void {
    $resolver = new class implements SettingScopeResolverInterface {
        public function resolve(array $scope = []): array
        {
            if (! isset($scope['type'])) {
                $scope['type'] = 'system';
            }

            if ($scope['type'] === 'app' && ! isset($scope['app'])) {
                $scope['app'] = 'dbshop';
            }

            return $scope;
        }
    };

    $manager = makeScopeManager($resolver);

    expect($manager->resolveScope(['type' => 'app']))->toBe([
        'type' => 'app',
        'app'  => 'dbshop',
    ]);
});

/**
 * 构造一个带内存 Repository 的 SettingManager
 */
function makeScopeManager(?SettingScopeResolverInterface $resolver = null): SettingManager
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
    }, $resolver);
}
