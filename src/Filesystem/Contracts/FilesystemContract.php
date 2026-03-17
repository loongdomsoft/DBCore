<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Filesystem\Contracts;

/**
 * 文件系统契约
 *
 * 定义 DBCore 统一文件系统抽象能力，屏蔽底层存储差异。
 */
interface FilesystemContract
{
    /**
     * 上传文件
     *
     * @param string               $path    存储路径
     * @param mixed                $file    文件内容或上传文件对象
     * @param array<string, mixed> $options 额外选项
     * @return string|false 存储路径或失败时返回 false
     */
    public function upload(string $path, mixed $file, array $options = []): string|false;

    /**
     * 获取文件访问 URL
     */
    public function url(string $path): string;

    /**
     * 删除文件
     */
    public function delete(string $path): bool;

    /**
     * 判断文件是否存在
     */
    public function exists(string $path): bool;

    /**
     * 获取文件元数据
     *
     * @return array<string, mixed>
     */
    public function metadata(string $path): array;
}
