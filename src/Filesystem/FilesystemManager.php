<?php

declare(strict_types=1);

namespace DBCore\Filesystem;

use Illuminate\Contracts\Foundation\Application;
use DBCore\Filesystem\Contracts\FileStorageInterface;
use DBCore\Filesystem\Drivers\LocalFileStorage;
use DBCore\Filesystem\Exceptions\InvalidFilesystemDiskException;

/**
 * 文件系统模块管理器
 *
 * 作为 Filesystem 模块对外的统一入口，负责以下职责：
 *
 * - 多驱动注册与管理：支持注册自定义 FileStorageInterface 驱动
 * - 按磁盘名称解析驱动实例：disk()
 * - 提供模块默认磁盘的快捷操作入口：exists()、put()、get()、delete()、url()
 *
 * FilesystemManager 通常由 DBCoreServiceProvider 以单例方式绑定到 IoC 容器。
 * 其他模块通过依赖注入获取实例，不应直接 new FilesystemManager()。
 *
 * 扩展方向：
 * - 注册 OSS / S3 等驱动：通过 registerDriver() 注入自定义工厂
 * - 多租户场景可在此层注入 tenantDisk() 方法，封装 scope 前缀逻辑
 * - 当前仅支持 local 驱动，后续阶段逐步扩展
 */
class FilesystemManager
{
    /**
     * Laravel 应用容器实例，用于解析 Filesystem 磁盘
     */
    protected Application $app;

    /**
     * 已解析的驱动实例缓存
     *
     * 键为磁盘名称，值为对应的 FileStorageInterface 实现实例。
     * 避免同一请求内重复实例化同一磁盘驱动。
     *
     * @var array<string, FileStorageInterface>
     */
    protected array $resolved = [];

    /**
     * 自定义驱动工厂注册表
     *
     * 键为磁盘名称，值为返回 FileStorageInterface 的工厂闭包。
     * 允许外部（如插件）注入自定义存储驱动。
     *
     * @var array<string, callable>
     */
    protected array $customDrivers = [];

    /**
     * 模块默认磁盘名称
     *
     * 优先读取 dbcore.filesystem.default_disk 配置；
     * 若未配置，则回退到 Laravel 全局默认磁盘。
     */
    protected string $defaultDisk;

    /**
     * 构造文件系统管理器实例
     *
     * @param Application $app Laravel 应用容器，由 ServiceProvider 注入
     */
    public function __construct(Application $app)
    {
        $this->app = $app;

        // 优先使用 DBCore 模块级默认磁盘配置，未配置则用 Laravel 全局默认磁盘
        $this->defaultDisk = config('dbcore.filesystem.default_disk')
            ?? config('filesystems.default', 'local');
    }

    /**
     * 获取指定磁盘的存储驱动实例
     *
     * 若该磁盘已解析过，则从缓存返回，避免重复实例化。
     * 若磁盘名称无效或驱动无法创建，则抛出异常。
     *
     * @param  string|null $disk 磁盘名称；为 null 时使用模块默认磁盘
     * @return FileStorageInterface
     *
     * @throws InvalidFilesystemDiskException 磁盘未注册或配置无效时抛出
     */
    public function disk(?string $disk = null): FileStorageInterface
    {
        $disk ??= $this->defaultDisk;

        // 命中缓存直接返回，避免重复构建实例
        if (isset($this->resolved[$disk])) {
            return $this->resolved[$disk];
        }

        $this->resolved[$disk] = $this->resolve($disk);

        return $this->resolved[$disk];
    }

    /**
     * 注册自定义存储驱动工厂
     *
     * 允许插件或上层应用为指定磁盘名称注入自定义驱动实现。
     * 工厂闭包接收磁盘名称作为参数，返回 FileStorageInterface 实例。
     *
     * 示例：
     *   $manager->registerDriver('oss', fn(string $disk) => new OssFileStorage($disk));
     *
     * @param  string   $disk    磁盘名称
     * @param  callable $factory 驱动工厂，签名：fn(string $disk): FileStorageInterface
     * @return void
     */
    public function registerDriver(string $disk, callable $factory): void
    {
        $this->customDrivers[$disk] = $factory;

        // 若该磁盘已有缓存实例，清除以便下次重新使用新工厂
        unset($this->resolved[$disk]);
    }

    /**
     * 判断默认磁盘上指定路径的文件是否存在
     *
     * @param  string $path 文件路径
     * @return bool
     */
    public function exists(string $path): bool
    {
        return $this->disk()->exists($path);
    }

    /**
     * 向默认磁盘的指定路径写入内容
     *
     * @param  string $path     目标文件路径
     * @param  string $contents 文件内容
     * @return bool
     */
    public function put(string $path, string $contents): bool
    {
        return $this->disk()->put($path, $contents);
    }

    /**
     * 从默认磁盘读取指定路径的文件内容
     *
     * @param  string $path 文件路径
     * @return string
     *
     * @throws \DBCore\Filesystem\Exceptions\FileNotFoundException 文件不存在时抛出
     */
    public function get(string $path): string
    {
        return $this->disk()->get($path);
    }

    /**
     * 从默认磁盘删除指定路径的文件
     *
     * @param  string $path 文件路径
     * @return bool
     */
    public function delete(string $path): bool
    {
        return $this->disk()->delete($path);
    }

    /**
     * 获取默认磁盘上指定路径文件的访问 URL
     *
     * @param  string $path 文件路径
     * @return string
     */
    public function url(string $path): string
    {
        return $this->disk()->url($path);
    }

    /**
     * 返回模块当前使用的默认磁盘名称
     *
     * @return string
     */
    public function getDefaultDisk(): string
    {
        return $this->defaultDisk;
    }

    /**
     * 解析指定磁盘名称对应的驱动实例
     *
     * 解析优先级：
     * 1. 自定义驱动工厂（registerDriver 注册的）
     * 2. 内置本地磁盘驱动（local / public 等）
     *
     * @param  string $disk 磁盘名称
     * @return FileStorageInterface
     *
     * @throws InvalidFilesystemDiskException 磁盘配置不存在时抛出
     */
    protected function resolve(string $disk): FileStorageInterface
    {
        // 优先使用外部注册的自定义工厂驱动
        if (isset($this->customDrivers[$disk])) {
            return ($this->customDrivers[$disk])($disk);
        }

        // 验证磁盘配置是否存在，避免 Laravel 抛出通用异常
        if (! $this->isDiskConfigured($disk)) {
            throw new InvalidFilesystemDiskException($disk);
        }

        // 默认使用本地驱动，委托 Laravel Storage facade 获取磁盘实例
        $laravelDisk = $this->app->make('filesystem')->disk($disk);

        return new LocalFileStorage($laravelDisk, $disk);
    }

    /**
     * 判断指定磁盘是否在 filesystems.php 中有配置
     *
     * @param  string $disk 磁盘名称
     * @return bool
     */
    protected function isDiskConfigured(string $disk): bool
    {
        return ! empty(config("filesystems.disks.{$disk}"));
    }
}
