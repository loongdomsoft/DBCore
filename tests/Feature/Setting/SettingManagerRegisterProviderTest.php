<?php

declare(strict_types=1);

use DBCore\Setting\Contracts\SettingDefinitionProviderInterface;
use DBCore\Setting\Contracts\SettingRepositoryInterface;
use DBCore\Setting\Data\SettingDefinition;
use DBCore\Setting\Data\SettingGroup;
use DBCore\Setting\Exceptions\SettingDefinitionException;
use DBCore\Setting\Managers\SettingManager;

/**
 * SettingManager registerProvider 功能测试
 */

test('registerProvider 注册分组与定义成功', function (): void {
    $manager = makeSettingManager();

    $manager->registerProvider(new class implements SettingDefinitionProviderInterface {
        public function getGroups(): array
        {
            return [
                new SettingGroup('general', '通用设置'),
            ];
        }

        public function getDefinitions(): array
        {
            return [
                new SettingDefinition('general.site_name', 'general', '站点名称'),
                new SettingDefinition('general.enabled', 'general', '是否启用', 'boolean', true),
            ];
        }
    });

    $definitions = $manager->getDefinitions();

    expect($definitions)->toHaveCount(2)
        ->and($manager->getDefinition('general.site_name'))->not()->toBeNull();
});

test('registerProvider 重复 key 抛出异常', function (): void {
    $manager = makeSettingManager();

    $providerA = new class implements SettingDefinitionProviderInterface {
        public function getGroups(): array
        {
            return [new SettingGroup('general', '通用设置')];
        }

        public function getDefinitions(): array
        {
            return [new SettingDefinition('general.site_name', 'general', '站点名称')];
        }
    };

    $providerB = new class implements SettingDefinitionProviderInterface {
        public function getGroups(): array
        {
            return [];
        }

        public function getDefinitions(): array
        {
            return [new SettingDefinition('general.site_name', 'general', '站点标题')];
        }
    };

    $manager->registerProvider($providerA);

    expect(fn () => $manager->registerProvider($providerB))
        ->toThrow(SettingDefinitionException::class);
});

/**
 * 构造一个带内存 Repository 的 SettingManager
 */
function makeSettingManager(): SettingManager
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
