<?php

declare(strict_types=1);

namespace DBCore\Setting;

use DBCore\Contracts\SettingRepositoryInterface;
use DBCore\Setting\Exceptions\SettingNotFoundException;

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
     * @param string      $key   配置键名
     * @param mixed       $value 配置值
     * @param string|null $type  类型提示（预留扩展点）
     */
    public function set(string $key, mixed $value, ?string $type = null): void
    {
        $this->repository->set($key, $value, $type);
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
     * 若键不存在，底层 Repository 应静默忽略。
     *
     * @param string $key 配置键名
     */
    public function forget(string $key): void
    {
        $this->repository->forget($key);
    }

    /**
     * 返回配置项快照，支持按键名前缀过滤
     *
     * 不传 $prefix 返回全量；传入前缀时只返回匹配条目。
     * 返回格式为 "group.key" => value。
     *
     * @param  string|null         $prefix 键名前缀（可选）
     * @return array<string, mixed>
     */
    public function all(?string $prefix = null): array
    {
        return $this->repository->all($prefix);
    }

    /**
     * 获取指定分组下的所有配置项
     *
     * 贪心 all() 的按前缀过滤符语糖，返回 "group.key" => value 格式。
     * 例如：getGroup('mail') 返回所有 "mail.*" 配置项。
     *
     * @param  string              $group 分组标识
     * @return array<string, mixed>
     */
    public function getGroup(string $group): array
    {
        // 直接传递副算数为 "group." 前缀，由 Repository 层进行过滤
        return $this->repository->all($group . '.');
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

    /**
     * 清除持久化缓存和内存缓存
     *
     * 委派给 Repository 实现，清空请求内存缓存与 Laravel Cache 快照。
     * 适用于测试坛置、部署后强制刷新等场景。
     */
    public function clearCache(): void
    {
        $this->repository->clearCache();
    }
}
