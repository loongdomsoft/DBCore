<?php

declare(strict_types=1);

namespace DBCore\Setting\Casters;

use DBCore\Setting\Contracts\SettingCasterInterface;
use DBCore\Setting\Data\SettingDefinition;

/**
 * 整数类型设置值转换器
 *
 * 将原始值转换为 int 类型。
 * 适用于 definition.type = 'integer' 的设置项。
 *
 * null 值：若 definition.nullable = true 则返回 null，否则返回 0。
 * 非数字字符串（如 'abc'）：intval() 转换后为 0。
 */
class IntegerSettingCaster implements SettingCasterInterface
{
    /**
     * 将原始值转换为 int 类型
     *
     * @param  mixed             $value      原始值
     * @param  SettingDefinition $definition 设置项定义
     * @return int|null
     */
    public function cast(mixed $value, SettingDefinition $definition): mixed
    {
        // null 值处理：允许 nullable 则透传，否则兜底为 0
        if ($value === null) {
            return $definition->isNullable() ? null : 0;
        }

        return (int) $value;
    }
}
