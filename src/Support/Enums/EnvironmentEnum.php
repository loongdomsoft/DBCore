<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Support\Enums;

/**
 * 运行环境枚举
 */
enum EnvironmentEnum: string
{
    /** 本地开发环境 */
    case Local = 'local';

    /** 测试环境 */
    case Testing = 'testing';

    /** 预发布环境 */
    case Staging = 'staging';

    /** 生产环境 */
    case Production = 'production';

    /**
     * 判断是否为生产环境
     */
    public function isProduction(): bool
    {
        return $this === self::Production;
    }

    /**
     * 判断是否为本地或测试环境
     */
    public function isDebug(): bool
    {
        return in_array($this, [self::Local, self::Testing], true);
    }
}
