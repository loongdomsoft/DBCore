<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Drivers;

use Illuminate\Contracts\Filesystem\Filesystem;
use DBCore\Filesystem\Contracts\FileStorageInterface;
use DBCore\Filesystem\Exceptions\FileNotFoundException;

/**
 * 本地磁盘文件存储驱动
 *
 * 基于 Laravel Filesystem（Flysystem）封装的本地磁盘驱动实现，
 * 实现 FileStorageInterface 定义的标准文件操作契约。
 *
 * 设计说明：
 * - 仅作为第一阶段基础占位实现，逻辑委托给 Laravel 内置 Filesystem
 * - 不处理图片处理、缩略图生成、云同步等业务逻辑
 * - 文件类型校验、大小限制等安全策略由调用方（FilesystemManager）负责
 *
 * 扩展方向：
 * - 参考本类结构可平行扩展 OssFileStorage、S3FileStorage 等驱动
 * - 多驱动均实现 FileStorageInterface，FilesystemManager 通过接口统一调用
 */
class LocalFileStorage implements FileStorageInterface
{
    /**
     * 底层 Laravel Filesystem 磁盘实例
     */
    protected Filesystem $storage;

    /**
     * 当前驱动对应的磁盘名称
     */
    protected string $disk;

    /**
     * 构造本地磁盘驱动实例
     *
     * @param Filesystem $storage Laravel Filesystem 磁盘实例（由 FilesystemManager 注入）
     * @param string     $disk    磁盘名称，与 config/filesystems.php 中的 key 对应
     */
    public function __construct(Filesystem $storage, string $disk)
    {
        $this->storage = $storage;
        $this->disk    = $disk;
    }

    /**
     * 判断指定路径的文件是否存在
     *
     * @param  string $path 文件路径（相对于磁盘根目录）
     * @return bool
     */
    public function exists(string $path): bool
    {
        return $this->storage->exists($path);
    }

    /**
     * 将内容写入指定路径
     *
     * 委托给 Laravel Filesystem::put()，目录不存在时自动创建。
     *
     * @param  string $path     目标文件路径
     * @param  string $contents 文件内容
     * @return bool
     */
    public function put(string $path, string $contents): bool
    {
        // Laravel Filesystem::put() 写入失败时返回 false，此处直接透传
        return $this->storage->put($path, $contents);
    }

    /**
     * 读取指定路径的文件内容
     *
     * @param  string $path 文件路径（相对于磁盘根目录）
     * @return string       文件内容
     *
     * @throws FileNotFoundException 文件不存在时抛出
     */
    public function get(string $path): string
    {
        // 先显式判断，确保抛出我们定义的领域异常，而非 Laravel 默认异常
        if (! $this->storage->exists($path)) {
            throw new FileNotFoundException($path, $this->disk);
        }

        return $this->storage->get($path) ?? '';
    }

    /**
     * 删除指定路径的文件
     *
     * 文件不存在时视为删除成功（幂等操作），不抛出异常。
     *
     * @param  string $path 文件路径（相对于磁盘根目录）
     * @return bool
     */
    public function delete(string $path): bool
    {
        if (! $this->storage->exists($path)) {
            // 文件本就不存在，幂等处理，直接返回成功
            return true;
        }

        return $this->storage->delete($path);
    }

    /**
     * 获取指定文件的访问 URL
     *
     * 本地驱动返回相对或绝对 URL，由底层 Flysystem 根据磁盘配置决定。
     * 私有文件的临时签名访问链接由上层策略或云存储驱动负责处理。
     *
     * @param  string $path 文件路径（相对于磁盘根目录）
     * @return string       文件 URL
     */
    public function url(string $path): string
    {
        return $this->storage->url($path);
    }

    /**
     * 返回当前驱动对应的磁盘名称
     *
     * @return string
     */
    public function getDisk(): string
    {
        return $this->disk;
    }
}
