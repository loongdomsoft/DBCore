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
 * 作为 Filesystem 模块对外的统一入口，职责严格限定为：
 *
 * - 协调 FilesystemRegistry 完成驱动的注册与解析
 * - 提供按磁盘名称获取驱动实例的入口：disk()
 * - 对外暴露默认磁盘的快捷操作：exists()、put()、get()、delete()、url()
 *
 * 驱动工厂的维护与实例缓存均委托给 FilesystemRegistry，
 * 本类不直接持有任何驱动集合，保持职责单一。
 *
 * FilesystemManager 通常由 DBCoreServiceProvider 以单例方式绑定到 IoC 容器，
 * 其他模块通过依赖注入获取实例，不应直接 new FilesystemManager()。
 *
 * 扩展方向：
 * - 注册 OSS / S3 等驱动：通过 registerDriver() 向 Registry 注入工厂
 * - 多租户场景可在此层扩展 tenantDisk()，封装 scope 前缀逻辑
 */
class FilesystemManager
{
    /**
     * Laravel 应用容器实例，用于解析底层 Filesystem 磁盘
     */
    protected Application $app;

    /**
     * 驱动注册表，维护工厂映射与已解析实例缓存
     */
    protected FilesystemRegistry $registry;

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
     * @param Application        $app      Laravel 应用容器，由 ServiceProvider 注入
     * @param FilesystemRegistry $registry 驱动注册表，由 ServiceProvider 注入
     */
    public function __construct(Application $app, FilesystemRegistry $registry)
    {
        $this->app      = $app;
        $this->registry = $registry;

        // 优先使用 DBCore 模块级磁盘配置，未配置则回退 Laravel 全局默认磁盘
        $this->defaultDisk = config('dbcore.filesystem.default_disk')
            ?? config('filesystems.default', 'local');
    }

    /**
     * 获取指定磁盘的存储驱动实例
     *
     * 解析顺序：Registry 缓存 → Registry 自定义工厂 → 内置 LocalFileStorage。
     * 解析成功后将实例写入 Registry 缓存，后续调用直接命中缓存。
     *
     * @param  string|null $disk 磁盘名称；为 null 时使用模块默认磁盘
     * @return FileStorageInterface
     *
     * @throws InvalidFilesystemDiskException 磁盘未配置且无自定义工厂时抛出
     */
    public function disk(?string $disk = null): FileStorageInterface
    {
        $disk ??= $this->defaultDisk;

        // 命中 Registry 缓存，直接返回，无需重新构建
        if ($this->registry->isResolved($disk)) {
            return $this->registry->getResolved($disk);
        }

        $driver = $this->resolve($disk);

        // 将构建好的实例写入缓存，后续调用无需再走解析流程
        $this->registry->putResolved($disk, $driver);

        return $driver;
    }

    /**
     * 注册自定义存储驱动工厂
     *
     * 委托给 FilesystemRegistry 存储工厂映射。
     * 工厂闭包接收磁盘名称作为参数，返回 FileStorageInterface 实例。
     *
     * 使用示例：
     *   $manager->registerDriver('oss', fn(string $disk) => new OssFileStorage($disk));
     *
     * @param  string   $disk    磁盘名称
     * @param  callable $factory 驱动工厂，签名：fn(string $disk): FileStorageInterface
     * @return void
     */
    public function registerDriver(string $disk, callable $factory): void
    {
        // 注册工厂的同时，Registry 内部会自动清除该磁盘的旧缓存
        $this->registry->register($disk, $factory);
    }

    /**
     * 判断默认磁盘上指定路径的文件是否存在
     *
     * @param  string $path 文件路径（相对于磁盘根目录）
     * @return bool
     */
    public function exists(string $path): bool
    {
        return $this->disk()->exists($path);
    }

    /**
     * 向默认磁盘的指定路径写入内容
     *
     * - 当 $contents 为字符串时，优先经由驱动注册表（Registry）路由，
     *   确保自定义驱动（OSS、S3 等）生效，行为与 get() / exists() / delete() 一致。
     * - 当 $contents 为 resource stream 时，字符串 API 无法满足，
     *   直接委托 Laravel 原生 Storage，保留 stream 写入与 $options 透传能力。
     *
     * @param  string            $path     目标文件路径（相对于磁盘根目录）
     * @param  string|resource   $contents 文件内容，支持字符串或可读 resource stream
     * @param  array<string,mixed> $options Laravel Storage put() 选项，如 visibility、mimetype 等；
     *                                      仅在 $contents 为 resource 时生效
     * @return bool                         写入成功返回 true
     */
    public function put(string $path, mixed $contents, array $options = []): bool
    {
        // 字符串内容：经驱动注册表路由，确保自定义驱动生效
        if (is_string($contents)) {
            return $this->disk()->put($path, $contents);
        }

        // resource stream：FileStorageInterface 不支持 stream，
        // 降级至 Laravel 原生 Storage 以保留完整透传能力
        return $this->app->make('filesystem')
            ->disk($this->defaultDisk)
            ->put($path, $contents, $options);
    }

    /**
     * 从默认磁盘读取指定路径的文件内容
     *
     * 文件不存在时返回 null，而非抛出异常，便于调用方进行 null 检查。
     *
     * @param  string      $path 文件路径（相对于磁盘根目录）
     * @return string|null       文件内容；文件不存在时返回 null
     */
    public function get(string $path): ?string
    {
        // 先判断文件是否存在，避免底层抛出异常，统一以 null 表达「不存在」语义
        if (! $this->disk()->exists($path)) {
            return null;
        }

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
     * 解析指定磁盘的驱动实例（不经过缓存层）
     *
     * 解析优先级：
     * 1. Registry 中已注册的自定义驱动工厂
     * 2. 内置 LocalFileStorage（需磁盘在 filesystems.php 中有配置）
     *
     * @param  string $disk 磁盘名称
     * @return FileStorageInterface
     *
     * @throws InvalidFilesystemDiskException 磁盘配置缺失且无自定义工厂时抛出
     */
    protected function resolve(string $disk): FileStorageInterface
    {
        // 优先使用 Registry 中外部注册的自定义工厂
        if ($this->registry->hasFactory($disk)) {
            return $this->registry->buildFromFactory($disk);
        }

        // 验证 filesystems.php 中磁盘配置是否存在，避免 Laravel 抛出通用异常
        if (! $this->isDiskConfigured($disk)) {
            throw new InvalidFilesystemDiskException($disk);
        }

        // 回退到内置本地驱动，从 Laravel Storage 工厂获取磁盘实例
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
