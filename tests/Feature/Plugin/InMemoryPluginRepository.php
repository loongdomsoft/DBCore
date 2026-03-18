<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Plugin;

use DBCore\Plugin\Contracts\PluginRepositoryInterface;
use DBCore\Plugin\Data\PluginState;

/**
 * 内存版 PluginRepository
 *
 * 用于 Feature 测试隔离，不依赖数据库，所有数据存储在内存数组中。
 * 每个测试用例均实例化新对象，互相隔离。
 */
class InMemoryPluginRepository implements PluginRepositoryInterface
{
    /** @var array<string, PluginState> */
    private array $store = [];

    /**
     * 返回所有插件状态
     *
     * @return array<string, PluginState>
     */
    public function all(): array
    {
        return $this->store;
    }

    /**
     * 按插件标识符查找状态，不存在则返回 null
     */
    public function find(string $plugin): ?PluginState
    {
        return $this->store[$plugin] ?? null;
    }

    /**
     * 持久化插件状态并返回已保存的实例
     */
    public function save(PluginState $state): PluginState
    {
        $this->store[$state->getName()] = $state;

        return $state;
    }

    /**
     * 删除插件状态记录
     */
    public function delete(string $plugin): bool
    {
        if (! isset($this->store[$plugin])) {
            return false;
        }

        unset($this->store[$plugin]);

        return true;
    }
}
