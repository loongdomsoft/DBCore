<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Data;

/**
 * 文件引用数据对象
 *
 * 表示平台内对某个文件的统一引用，包含磁盘、路径、可见性与元数据。
 * 作为路径生成、定位、URL 解析的输入载体。
 *
 * 字段说明：
 * - disk        Laravel 磁盘名称，对应 config/filesystems.php
 * - path        相对于磁盘根目录的路径
 * - visibility  可见性：'public' | 'private'
 * - metadata    附加元数据，如 mime_type、size 等
 */
final class FileReference
{
    public function __construct(
        private readonly string $disk,
        private readonly string $path,
        private readonly string $visibility = 'private',
        private readonly array $metadata = [],
    ) {}

    /**
     * 获取磁盘名称
     */
    public function getDisk(): string
    {
        return $this->disk;
    }

    /**
     * 获取相对于磁盘根目录的路径
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * 获取可见性（'public' | 'private'）
     */
    public function getVisibility(): string
    {
        return $this->visibility;
    }

    /**
     * 获取附加元数据
     *
     * @return array<string, mixed>
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    /**
     * 序列化为关联数组
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'disk'       => $this->disk,
            'path'       => $this->path,
            'visibility' => $this->visibility,
            'metadata'   => $this->metadata,
        ];
    }
}
