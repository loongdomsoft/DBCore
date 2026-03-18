<?php

declare(strict_types=1);

namespace DBCore\Setting\Exceptions;

/**
 * 设置作用域异常
 *
 * 在以下场景抛出：
 * - 作用域数组缺少必要字段（如 app 级作用域未提供 'app' 键）
 * - 作用域 type 值不在已知枚举范围内且不可容忍时
 *
 * 继承自 SettingException，可被统一捕获处理。
 */
class SettingScopeException extends SettingException
{
    /**
     * 构造作用域字段缺失异常
     *
     * @param string $field 缺失的字段名
     * @param string $type  所属作用域类型标识
     */
    public static function missingField(string $field, string $type): static
    {
        return new static("作用域类型 [{$type}] 的 scope 数组缺少必要字段 [{$field}]。");
    }

    /**
     * 构造作用域类型未知异常
     *
     * @param string $type 未知的作用域类型值
     */
    public static function unknownType(string $type): static
    {
        return new static("未知的设置作用域类型 [{$type}]，当前支持：system、app、plugin。");
    }
}
