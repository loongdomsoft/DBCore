<?php

declare(strict_types=1);

namespace DBCore\Setting\Enums;

/**
 * 设置作用域类型枚举
 *
 * 定义 Setting 模块支持的作用域维度，用于限定配置项的生效范围。
 *
 * 当前第一轮只做规范化，不实现复杂的 tenant / merchant / user 多级作用域，
 * 但设计上保留后续扩展余地（可增加更多 case，不影响现有逻辑）。
 *
 * 作用域格式约定（统一使用 scope 数组传递）：
 * - system 级：['type' => 'system']
 * - app 级：  ['type' => 'app', 'app' => 'dbshop']
 * - plugin 级：['type' => 'plugin', 'plugin' => 'example-plugin']
 */
enum SettingScopeType: string
{
    /**
     * 系统全局作用域
     *
     * 适用于整个平台共享的配置，无需区分产品或插件。
     * 这是默认兜底作用域。
     */
    case System = 'system';

    /**
     * 应用/产品作用域
     *
     * 适用于特定产品线（如 dbshop、dbmall、dberp）独立持有的配置。
     * scope 数组中需携带 'app' 键标识产品标识符。
     */
    case App = 'app';

    /**
     * 插件作用域
     *
     * 适用于特定插件独立持有的配置，与系统全局配置隔离。
     * scope 数组中需携带 'plugin' 键标识插件名称。
     */
    case Plugin = 'plugin';

    /**
     * 判断是否为系统级作用域
     */
    public function isSystem(): bool
    {
        return $this === self::System;
    }

    /**
     * 根据 scope 数组中的 type 字段解析枚举值
     *
     * 若 type 不在已知枚举范围内，返回默认的 System。
     *
     * @param  array<string, mixed> $scope scope 数组
     */
    public static function fromScope(array $scope): self
    {
        $type = $scope['type'] ?? 'system';

        return self::tryFrom($type) ?? self::System;
    }

    /**
     * 返回该作用域类型的中文标签，适用于 UI 展示
     */
    public function label(): string
    {
        return match ($this) {
            self::System => '系统全局',
            self::App    => '应用级',
            self::Plugin => '插件级',
        };
    }
}
