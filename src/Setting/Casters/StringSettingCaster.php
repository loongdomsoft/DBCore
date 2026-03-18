<?php

declare(strict_types=1);

namespace DBCore\Setting\Casters;

use DBCore\Setting\Contracts\SettingCasterInterface;
use DBCore\Setting\Data\SettingDefinition;

/**
 * 字符串类型设置值转换器
 *
 * 将原始值转换为 string 类型。
 * 适用于 definition.type = 'string' 的设置项。
 *
 * null 值：若 definition.nullable = true 则返回 null，否则返回空字符串 ''。
 * 数组 / 对象类型会通过 json_encode 转为 JSON 字符串，避免 PHP Warning。
 */
class StringSettingCaster implements SettingCasterInterface
{
    /**
     * 将原始值转换为 string 类型
     *
     * @param  mixed             $value      原始值
     * @param  SettingDefinition $definition 设置项定义
     * @return string|null
     */
    public function cast(mixed $value, SettingDefinition $definition): mixed
    {
        // null 值处理：允许 nullable 则透传，否则兜底为空字符串
        if ($value === null) {
            return $definition->isNullable() ? null : '';
        }

        // 数组或对象不能直接转为字符串，用 JSON 编码避免错误
        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE) ?: '';
        }

        return (string) $value;
    }
}
