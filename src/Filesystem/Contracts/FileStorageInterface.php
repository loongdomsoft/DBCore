<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Contracts;

/**
 * 文件存储驱动契约接口
 *
 * 定义 DBCore Filesystem 模块中所有存储驱动必须实现的标准能力。
 * 调用方（FilesystemManager）只依赖本接口，不感知底层驱动实现，
 * 从而支持无缝切换本地磁盘（Local）、阿里云 OSS、Amazon S3 等驱动。
 *
 * 方法命名与 Laravel Filesystem 驱动保持语义一致，便于适配层对接。
 *
 * 安全说明：
 * - put() 写入前必须在调用方完成文件类型与大小校验
 * - url() 对私有文件应返回带签名的临时访问链接
 * - path 参数禁止接受外部用户原始输入，必须经过清洗
 */
interface FileStorageInterface
{
    /**
     * 判断指定路径的文件是否存在
     *
     * @param  string $path 文件路径（相对于磁盘根目录）
     * @return bool
     */
    public function exists(string $path): bool;

    /**
     * 将内容写入指定路径
     *
     * 若目标目录不存在，实现类应自动创建。
     * 写入失败时应抛出异常，而非静默返回。
     *
     * @param  string $path     目标文件路径（相对于磁盘根目录）
     * @param  string $contents 文件内容
     * @return bool             写入成功返回 true
     */
    public function put(string $path, string $contents): bool;

    /**
     * 读取指定路径的文件内容
     *
     * @param  string $path 文件路径（相对于磁盘根目录）
     * @return string       文件内容
     *
     * @throws \DBCore\Filesystem\Exceptions\FileNotFoundException 文件不存在时抛出
     */
    public function get(string $path): string;

    /**
     * 删除指定路径的文件
     *
     * 文件不存在时不抛出异常，视为删除成功（幂等操作）。
     *
     * @param  string $path 文件路径（相对于磁盘根目录）
     * @return bool         操作结果
     */
    public function delete(string $path): bool;

    /**
     * 获取指定文件的访问 URL
     *
     * 对公开文件返回直接访问 URL；
     * 对私有文件，实现类应返回带签名的临时访问链接。
     *
     * @param  string $path 文件路径（相对于磁盘根目录）
     * @return string       可访问的 URL
     */
    public function url(string $path): string;

    /**
     * 返回当前驱动所对应的磁盘名称标识
     *
     * 与 config/filesystems.php 中的 disk 名称对应。
     *
     * @return string
     */
    public function getDisk(): string;
}
