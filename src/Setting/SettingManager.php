<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Setting;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Loongdomsoft\DBCore\Setting\Contracts\SettingRepositoryContract;

/**
 * 配置管理器
 *
 * 提供带缓存能力的系统配置读写管理，支持内存级缓存与持久化缓存。
 */
class SettingManager
{
    /**
     * 内存级配置缓存
     *
     * @var array<string, mixed>|null
     */
    protected ?array $cache = null;

    public function __construct(
        /** 配置仓储实现 */
        protected SettingRepositoryContract $repository,
        /** 缓存仓储 */
        protected CacheRepository $cacheRepository,
        /** 是否启用缓存 */
        protected bool $cacheEnabled = true,
        /** 缓存键 */
        protected string $cacheKey = 'dbcore.settings',
        /** 缓存 TTL（秒） */
        protected int $cacheTtl = 3600,
    ) {}

    /**
     * 获取配置值（优先从内存缓存读取）
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->loadAll();

        return $all[$key] ?? $default;
    }

    /**
     * 设置配置值
     */
    public function set(string $key, mixed $value): void
    {
        $this->repository->set($key, $value);
        $this->invalidateCache();
    }

    /**
     * 批量设置配置
     *
     * @param array<string, mixed> $settings
     */
    public function setMany(array $settings): void
    {
        $this->repository->setMany($settings);
        $this->invalidateCache();
    }

    /**
     * 判断配置键是否存在
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->loadAll());
    }

    /**
     * 删除配置项
     */
    public function forget(string $key): void
    {
        $this->repository->forget($key);
        $this->invalidateCache();
    }

    /**
     * 获取全部配置
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->loadAll();
    }

    /**
     * 加载所有配置（含内存缓存机制）
     *
     * @return array<string, mixed>
     */
    protected function loadAll(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        if ($this->cacheEnabled) {
            $this->cache = $this->cacheRepository->remember(
                $this->cacheKey,
                $this->cacheTtl,
                fn () => $this->repository->all()
            );
        } else {
            $this->cache = $this->repository->all();
        }

        return $this->cache;
    }

    /**
     * 清除缓存（内存缓存与持久化缓存同时清除）
     */
    protected function invalidateCache(): void
    {
        $this->cache = null;

        if ($this->cacheEnabled) {
            $this->cacheRepository->forget($this->cacheKey);
        }
    }
}
