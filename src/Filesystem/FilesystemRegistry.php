<?php

declare(strict_types=1);

namespace DBCore\Filesystem;

use DBCore\Filesystem\Contracts\FileStorageInterface;

/**
 * 文件存储驱动注册表
 *
 * 专职维护两类数据结构，不包含任何文件操作逻辑：
 *
 * 1. 驱动工厂映射（$factories）：
 *    磁盘名称 → 返回 FileStorageInterface 的工厂闭包。
 *    允许外部（ServiceProvider、插件）在运行时注册自定义驱动，
 *    如 OssFileStorage、S3FileStorage 等，而无需修改 FilesystemManager。
 *
 * 2. 已解析实例缓存（$resolved）：
 *    磁盘名称 → 已实例化的 FileStorageInterface。
 *    避免同一请求内对同一磁盘重复实例化驱动。
 *
 * FilesystemManager 通过本类存取驱动工厂与缓存实例，
 * 自身只负责协调与对外公开 API。
 */
class FilesystemRegistry
{
    /**
     * 已注册的驱动工厂映射
     *
     * 键为磁盘名称，值为接收磁盘名称并返回 FileStorageInterface 的工厂闭包。
     * 签名约定：fn(string $disk): FileStorageInterface
     *
     * @var array<string, callable>
     */
    protected array $factories = [];

    /**
     * 已解析的驱动实例缓存
     *
     * 键为磁盘名称，值为已实例化的 FileStorageInterface 实现。
     *
     * @var array<string, FileStorageInterface>
     */
    protected array $resolved = [];

    /**
     * 注册指定磁盘的驱动工厂
     *
     * 同名重复注册时，新工厂覆盖旧工厂，并自动清除已缓存的旧实例，
     * 确保下次 resolve 时使用新工厂重建驱动。
     *
     * @param  string   $disk    磁盘名称，与 config/filesystems.php 中的 key 对应
     * @param  callable $factory 驱动工厂，签名：fn(string $disk): FileStorageInterface
     * @return void
     */
    public function register(string $disk, callable $factory): void
    {
        $this->factories[$disk] = $factory;

        // 清除旧缓存，确保注册新工厂后下次调用重新实例化
        unset($this->resolved[$disk]);
    }

    /**
     * 判断指定磁盘是否已注册自定义驱动工厂
     *
     * @param  string $disk 磁盘名称
     * @return bool
     */
    public function hasFactory(string $disk): bool
    {
        return isset($this->factories[$disk]);
    }

    /**
     * 通过已注册的工厂构建指定磁盘的驱动实例
     *
     * 调用前应先通过 hasFactory() 确认工厂存在。
     *
     * @param  string $disk 磁盘名称
     * @return FileStorageInterface
     */
    public function buildFromFactory(string $disk): FileStorageInterface
    {
        return ($this->factories[$disk])($disk);
    }

    /**
     * 判断指定磁盘的驱动实例是否已被缓存
     *
     * @param  string $disk 磁盘名称
     * @return bool
     */
    public function isResolved(string $disk): bool
    {
        return isset($this->resolved[$disk]);
    }

    /**
     * 获取指定磁盘已缓存的驱动实例
     *
     * 调用前应先通过 isResolved() 确认缓存存在。
     *
     * @param  string $disk 磁盘名称
     * @return FileStorageInterface
     */
    public function getResolved(string $disk): FileStorageInterface
    {
        return $this->resolved[$disk];
    }

    /**
     * 将驱动实例写入缓存
     *
     * 由 FilesystemManager::resolve() 在成功构建驱动后调用。
     *
     * @param  string               $disk   磁盘名称
     * @param  FileStorageInterface $driver 已实例化的驱动
     * @return void
     */
    public function putResolved(string $disk, FileStorageInterface $driver): void
    {
        $this->resolved[$disk] = $driver;
    }

    /**
     * 清除指定磁盘的实例缓存
     *
     * 适用于测试环境重置驱动或热更新驱动配置的场景。
     *
     * @param  string $disk 磁盘名称
     * @return void
     */
    public function forgetResolved(string $disk): void
    {
        unset($this->resolved[$disk]);
    }

    /**
     * 返回所有已注册自定义工厂的磁盘名称列表
     *
     * @return list<string>
     */
    public function registeredDisks(): array
    {
        return array_keys($this->factories);
    }
}
