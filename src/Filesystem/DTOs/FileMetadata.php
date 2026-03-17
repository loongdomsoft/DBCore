<?php

declare(strict_types=1);

namespace DBCore\Filesystem\DTOs;

use DBCore\Filesystem\Enums\FileVisibility;

/**
 * 文件元数据值对象
 *
 * 以不可变值对象（Value Object）方式封装文件的基础元数据描述。
 * 不持有业务语义，仅描述文件在存储层的客观属性。
 *
 * 适用场景：
 * - 文件上传成功后，向上层返回文件描述信息
 * - 存储层查询文件属性时的标准数据载体
 * - 跨模块传递文件信息时的契约 DTO
 *
 * 本类为只读值对象，构造后属性不可修改，线程安全。
 */
final class FileMetadata
{
    /**
     * 构造文件元数据值对象
     *
     * @param string         $path       文件路径（相对于磁盘根目录）
     * @param string         $disk       所在磁盘名称（对应 filesystems.php 的 disk key）
     * @param string         $name       文件名（含扩展名）
     * @param int            $size       文件大小（字节数）
     * @param string         $mimeType   MIME 类型，例如 "image/jpeg"
     * @param FileVisibility $visibility 文件可见性
     */
    public function __construct(
        public readonly string         $path,
        public readonly string         $disk,
        public readonly string         $name,
        public readonly int            $size,
        public readonly string         $mimeType,
        public readonly FileVisibility $visibility,
    ) {}

    /**
     * 从关联数组构造实例（工厂方法）
     *
     * 适用于从存储层或持久化记录中还原元数据。
     * 数组键名需与构造参数一一对应。
     *
     * @param  array<string, mixed> $data 元数据关联数组
     * @return static
     */
    public static function fromArray(array $data): static
    {
        return new static(
            path:       $data['path'],
            disk:       $data['disk'],
            name:       $data['name'],
            size:       (int) $data['size'],
            mimeType:   $data['mimeType'],
            // 字符串转枚举，键名不合法时会抛出 ValueError
            visibility: FileVisibility::from($data['visibility']),
        );
    }

    /**
     * 将元数据转换为关联数组
     *
     * 适用于序列化存储、API 响应构建或日志记录。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'path'       => $this->path,
            'disk'       => $this->disk,
            'name'       => $this->name,
            'size'       => $this->size,
            'mimeType'   => $this->mimeType,
            'visibility' => $this->visibility->value,
        ];
    }

    /**
     * 判断文件是否公开可见
     */
    public function isPublic(): bool
    {
        return $this->visibility->isPublic();
    }

    /**
     * 返回文件扩展名（不含点号），例如 "jpg"
     *
     * 无扩展名时返回空字符串。
     */
    public function extension(): string
    {
        return pathinfo($this->name, PATHINFO_EXTENSION);
    }

    /**
     * 以人类可读的方式返回文件大小，例如 "1.23 MB"
     */
    public function humanSize(): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $size  = $this->size;
        $index = 0;

        // 逐级换算，最多保留两位小数
        while ($size >= 1024 && $index < count($units) - 1) {
            $size /= 1024;
            $index++;
        }

        return round($size, 2) . ' ' . $units[$index];
    }
}
