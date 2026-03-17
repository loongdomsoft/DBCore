<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Enums;

/**
 * 文件可见性枚举
 *
 * 描述文件在存储层的访问可见性策略。
 * 本枚举对应 Laravel Filesystem 的 visibility 参数约定，
 * 同时兼容本地磁盘（文件权限）、OSS、S3 等云存储驱动的访问控制语义。
 *
 * 状态说明：
 * - Public：文件可通过公开 URL 直接访问
 * - Private：文件仅限授权访问，不对外公开
 */
enum FileVisibility: string
{
    /** 公开可见，任何人均可通过 URL 访问 */
    case Public = 'public';

    /** 私有，仅授权用户或系统内部可访问 */
    case Private = 'private';

    /**
     * 判断当前可见性是否为公开
     */
    public function isPublic(): bool
    {
        return $this === self::Public;
    }

    /**
     * 判断当前可见性是否为私有
     */
    public function isPrivate(): bool
    {
        return $this === self::Private;
    }

    /**
     * 返回可见性的中文标签，适用于后台 UI 展示
     */
    public function label(): string
    {
        return match ($this) {
            self::Public  => '公开',
            self::Private => '私有',
        };
    }
}
