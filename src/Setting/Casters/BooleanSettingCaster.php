<?php

declare(strict_types=1);

namespace DBCore\Setting\Casters;

use DBCore\Setting\Contracts\SettingCasterInterface;
use DBCore\Setting\Data\SettingDefinition;

/**
 * 布尔类型设置值转换器
 *
 * 将常见 truthy / falsy 值统一转换为原生 bool 类型。
 * 适用于 definition.type = 'boolean' 的设置项。
 *
 * truthy 输入（转为 true）：true, 1, '1', 'true', 'yes', 'on'
 * falsy 输入（转为 false）：false, 0, '0', 'false', 'no', 'off', ''
 * null 值：若 definition.nullable = true 则返回 null，否则返回 false
 */
class BooleanSettingCaster implements SettingCasterInterface
{
    /**
     * 将原始值转换为 bool 类型
     *
     * null 值按 definition.nullable 决定是否透传。
     *
     * @param  mixed             $value      原始值
     * @param  SettingDefinition $definition 设置项定义
     * @return bool|null
     */
    public function cast(mixed $value, SettingDefinition $definition): mixed
    {
        // null 值处理：允许 nullable 则透传，否则兜底为 false
        if ($value === null) {
            return $definition->isNullable() ? null : false;
        }

        // 字符串特殊值映射
        if (is_string($value)) {
            $lower = strtolower(trim($value));

            if (in_array($lower, ['true', '1', 'yes', 'on'], true)) {
                return true;
            }

            if (in_array($lower, ['false', '0', 'no', 'off', ''], true)) {
                return false;
            }
        }

        // 其余值直接做 PHP 隐式布尔转换
        return (bool) $value;
    }
}
