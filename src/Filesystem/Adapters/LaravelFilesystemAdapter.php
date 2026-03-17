<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Adapters;

use Illuminate\Contracts\Filesystem\Cloud;
use DBCore\Filesystem\Contracts\FileStorageInterface;
use DBCore\Filesystem\Exceptions\FileNotFoundException;

/**
 * Laravel Filesystem 适配器
 *
 * 将 Laravel 原生的 Illuminate\Contracts\Filesystem\Filesystem（即 Storage::disk()
 * 返回的磁盘实例）适配为 DBCore FileStorageInterface 契约，
 * 使 FilesystemManager 得以通过统一接口驱动任意 Laravel 磁盘（local、s3、oss 等）。
 *
 * 设计原则：
 * - 本类是纯粹的适配层，不承载任何业务逻辑
 * - 所有操作均委托给底层 Laravel Filesystem 磁盘，不做额外处理
 * - 文件类型、大小、权限等校验由上层（FilesystemManager 或 Service）负责
 * - 可作为自定义云存储适配器（OSS、S3）的参考基类
 *
 * 使用示例：
 *   $adapter = new LaravelFilesystemAdapter(Storage::disk('public'), 'public');
 *   $manager->registerDriver('public', fn() => $adapter);
 */
class LaravelFilesystemAdapter implements FileStorageInterface
{
    /**
     * 底层 Laravel Cloud Filesystem 磁盘实例
     *
     * 使用 Cloud 契约（继承自 Filesystem），因其定义了 url() 方法，
     * 覆盖本地磁盘、S3、OSS 等所有支持外部访问 URL 的驱动。
     */
    protected Cloud $disk;

    /**
     * 当前适配器对应的磁盘名称标识
     *
     * 与 config/filesystems.php 中 disks 的键名对应，
     * 用于异常信息与日志上下文追踪。
     */
    protected string $diskName;

    /**
     * 构造 Laravel Filesystem 适配器实例
     *
     * @param Cloud  $disk     Laravel Cloud Filesystem 磁盘实例，由外部（FilesystemManager）注入
     * @param string $diskName 磁盘名称标识，与 filesystems.php 中 disks 的键名一致
     */
    public function __construct(Cloud $disk, string $diskName)
    {
        $this->disk     = $disk;
        $this->diskName = $diskName;
    }

    /**
     * 判断指定路径的文件是否存在
     *
     * @param  string $path 文件路径（相对于磁盘根目录）
     * @return bool
     */
    public function exists(string $path): bool
    {
        return $this->disk->exists($path);
    }

    /**
     * 将内容写入指定路径
     *
     * 委托给 Laravel Filesystem::put()，底层 Flysystem 会自动创建缺失的目录层级。
     * 写入失败（权限不足、磁盘满等）时返回 false。
     *
     * @param  string $path     目标文件路径（相对于磁盘根目录）
     * @param  string $contents 文件内容
     * @return bool             写入成功返回 true
     */
    public function put(string $path, string $contents): bool
    {
        return $this->disk->put($path, $contents);
    }

    /**
     * 读取指定路径的文件内容
     *
     * 先显式检查文件是否存在，确保抛出 DBCore 领域异常，
     * 而非 Laravel 内部的 FileNotFoundException，保持异常边界清晰。
     *
     * @param  string $path 文件路径（相对于磁盘根目录）
     * @return string       文件内容
     *
     * @throws FileNotFoundException 文件不存在时抛出
     */
    public function get(string $path): string
    {
        // 显式检查，确保以领域异常而非底层通用异常表达"文件不存在"语义
        if (! $this->disk->exists($path)) {
            throw new FileNotFoundException($path, $this->diskName);
        }

        return $this->disk->get($path) ?? '';
    }

    /**
     * 删除指定路径的文件
     *
     * 文件不存在时视为删除成功（幂等操作），不抛出异常，
     * 适用于重复调用或并发场景下的安全清理。
     *
     * @param  string $path 文件路径（相对于磁盘根目录）
     * @return bool         操作结果
     */
    public function delete(string $path): bool
    {
        // 文件不存在时直接返回 true，保证幂等性
        if (! $this->disk->exists($path)) {
            return true;
        }

        return $this->disk->delete($path);
    }

    /**
     * 获取指定文件的访问 URL
     *
     * 公开磁盘返回可直接访问的绝对 URL；
     * 私有磁盘（如 s3 private bucket）需由具体驱动适配器覆盖本方法，
     * 返回带签名的临时访问链接。
     *
     * @param  string $path 文件路径（相对于磁盘根目录）
     * @return string       文件访问 URL
     */
    public function url(string $path): string
    {
        return $this->disk->url($path);
    }

    /**
     * 返回当前适配器对应的磁盘名称标识
     *
     * @return string
     */
    public function getDisk(): string
    {
        return $this->diskName;
    }

    /**
     * 返回底层 Laravel Cloud Filesystem 磁盘实例
     *
     * 供需要访问底层磁盘扩展能力（如 temporaryUrl、listContents 等）
     * 的调用方直接使用，适配层之外的操作不经本类代理。
     *
     * @return Cloud
     */
    public function getLaravelDisk(): Cloud
    {
        return $this->disk;
    }
}
