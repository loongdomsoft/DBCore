<?php

declare(strict_types=1);

namespace DBCore\Setting\Repositories;

use DBCore\Setting\Contracts\SettingRepositoryInterface;

/**
 * 作用域感知设置仓储适配器
 *
 * 该实现用于桥接第三阶段 Setting 新契约（带 scope 参数）与
 * 第二阶段已落地的旧仓储契约（仅 key 读写）。
 *
 * 设计目标：
 * - 不改动现有 core_settings 表结构
 * - 不破坏旧 SettingManager 与旧 Contract 的兼容性
 * - 通过“作用域前缀 + 原始 key”生成隔离键，实现 system / app / plugin 最小隔离
 *
 * 键编码规则：
 * - system: key 原样保存
 * - app:    app:{app}:{key}
 * - plugin: plugin:{plugin}:{key}
 */
class ScopedSettingRepository implements SettingRepositoryInterface
{
    /**
     * 构造作用域仓储适配器
     *
     * 依赖旧仓储契约，由 ServiceProvider 负责注入。
     */
    public function __construct(
        protected readonly \DBCore\Contracts\SettingRepositoryInterface $repository,
    ) {}

    /**
     * 读取指定键在给定作用域下的配置值
     *
     * @param  string               $key   配置键名
     * @param  array<string, mixed> $scope 作用域数组
     * @return mixed
     */
    public function get(string $key, array $scope = []): mixed
    {
        $scopedKey = $this->buildScopedKey($key, $scope);

        return $this->repository->get($scopedKey, null);
    }

    /**
     * 写入或更新指定键在给定作用域下的配置值
     *
     * @param  string               $key   配置键名
     * @param  mixed                $value 配置值
     * @param  array<string, mixed> $scope 作用域数组
     */
    public function set(string $key, mixed $value, array $scope = []): bool
    {
        $scopedKey = $this->buildScopedKey($key, $scope);

        $this->repository->set($scopedKey, $value);

        return true;
    }

    /**
     * 判断指定键在给定作用域下是否存在
     *
     * @param  string               $key   配置键名
     * @param  array<string, mixed> $scope 作用域数组
     */
    public function has(string $key, array $scope = []): bool
    {
        $scopedKey = $this->buildScopedKey($key, $scope);

        return $this->repository->has($scopedKey);
    }

    /**
     * 删除指定键在给定作用域下的配置项
     *
     * @param  string               $key   配置键名
     * @param  array<string, mixed> $scope 作用域数组
     */
    public function forget(string $key, array $scope = []): bool
    {
        $scopedKey = $this->buildScopedKey($key, $scope);

        $this->repository->forget($scopedKey);

        return true;
    }

    /**
     * 构建带作用域前缀的存储键
     *
     * @param  string               $key   原始设置键名
     * @param  array<string, mixed> $scope 作用域数组
     */
    protected function buildScopedKey(string $key, array $scope = []): string
    {
        $type = (string) ($scope['type'] ?? 'system');

        if ($type === 'app') {
            $app = (string) ($scope['app'] ?? 'default');

            return "app:{$app}:{$key}";
        }

        if ($type === 'plugin') {
            $plugin = (string) ($scope['plugin'] ?? 'default');

            return "plugin:{$plugin}:{$key}";
        }

        // system 级作用域直接使用原始 key，保持与第二阶段数据兼容
        return $key;
    }
}
