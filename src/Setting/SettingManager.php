<?php

declare(strict_types=1);

namespace DBCore\Setting;

use DBCore\Contracts\SettingRepositoryInterface;
use DBCore\Setting\DTOs\SettingItem;
use DBCore\Setting\Exceptions\SettingNotFoundException;
use DBCore\Setting\Repositories\DatabaseSettingRepository;

/**
 * 配置模块管理器
 *
 * 作为 Setting 模块对外的统一入口，封装底层 Repository 的调用，
 * 提供以下层次的能力：
 * - 基础读写：get / set / has / forget
 * - 安全读取：getOrFail（键不存在时抛出异常）
 * - 批量操作：setMany / getGroup
 * - 预加载：preload（批量加载 autoload 配置项到内存）
 *
 * SettingManager 通常由 DBCoreServiceProvider 以单例形式绑定到 IoC 容器，
 * 其他模块通过依赖注入获取实例，不应直接 new SettingManager()。
 *
 * 扩展点说明：
 * - Repository 通过构造函数注入，支持替换为 FileSettingRepository 等其他驱动
 * - 未来可在此层引入分布式缓存（如 Redis），叠加在 Repository 之上
 * - 多租户场景可在此中加入 tenant scope 前缀逻辑
 */
class SettingManager
{
    /**
     * 当前使用的配置存储 Repository 实例
     */
    protected SettingRepositoryInterface $repository;

    /**
     * 构造配置管理器实例
     *
     * Repository 通过依赖注入传入，默认使用 DatabaseSettingRepository。
     * 调用方（ServiceProvider）可根据 dbcore.setting.driver 配置项决定注入哪个实现。
     */
    public function __construct(SettingRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * 读取指定键的配置值
     *
     * 键不存在时返回 $default，不抛出异常。
     * 键名建议使用 "group.key" 格式，例如 "mail.driver"。
     *
     * @param  string $key     配置键名
     * @param  mixed  $default 键不存在时的返回值
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->repository->get($key, $default);
    }

    /**
     * 读取指定键的配置值，键不存在时抛出异常
     *
     * 适用于必须存在的关键配置项，让错误在最早的阶段暴露。
     *
     * @param  string $key 配置键名
     * @return mixed
     *
     * @throws SettingNotFoundException 键不存在时抛出
     */
    public function getOrFail(string $key): mixed
    {
        if (! $this->repository->has($key)) {
            // 键不存在，抛出明确异常，提示调用方先写入该配置
            throw new SettingNotFoundException($key);
        }

        return $this->repository->get($key);
    }

    /**
     * 写入或更新指定键的配置值
     *
     * @param string $key   配置键名
     * @param mixed  $value 配置值
     */
    public function set(string $key, mixed $value): void
    {
        $this->repository->set($key, $value);
    }

    /**
     * 批量写入多个配置项
     *
     * 适用于模块安装时一次性写入默认配置集。
     * 每一对键值均独立写入，单条失败不影响其他条目（调用方可自行包装事务）。
     *
     * @param array<string, mixed> $items 关联数组，键为配置键名，值为配置值
     */
    public function setMany(array $items): void
    {
        foreach ($items as $key => $value) {
            $this->repository->set($key, $value);
        }
    }

    /**
     * 判断指定键是否存在
     *
     * @param string $key 配置键名
     */
    public function has(string $key): bool
    {
        return $this->repository->has($key);
    }

    /**
     * 删除指定键的配置项
     *
     * 若底层 Repository 实现未提供 forget() 方法，
     * 子类可重写此方法以实现自定义删除逻辑。
     *
     * @param string $key 配置键名
     */
    public function forget(string $key): void
    {
        // 仅 DatabaseSettingRepository 支持 forget()，动态分发调用
        if ($this->repository instanceof DatabaseSettingRepository) {
            $this->repository->forget($key);
        }
    }

    /**
     * 获取指定分组下的所有配置项
     *
     * 返回 SettingItem 数组，适用于批量读取某模块的全部配置。
     * 例如：getGroup('mail') 获取所有邮件相关配置。
     *
     * @param  string        $group 分组标识
     * @return list<SettingItem>
     */
    public function getGroup(string $group): array
    {
        // 仅 DatabaseSettingRepository 支持分组查询
        if ($this->repository instanceof DatabaseSettingRepository) {
            return $this->repository->getGroup($group);
        }

        return [];
    }

    /**
     * 返回当前使用的 Repository 实例
     *
     * 暴露此方法供需要直接访问底层存储的场景使用，
     * 一般情况下不建议绕过 Manager 直接操作 Repository。
     */
    public function repository(): SettingRepositoryInterface
    {
        return $this->repository;
    }
}
