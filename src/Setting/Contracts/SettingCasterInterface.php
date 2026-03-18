<?php

declare(strict_types=1);

namespace DBCore\Setting\Contracts;

use DBCore\Setting\Data\SettingDefinition;

/**
 * 设置值类型转换契约接口
 *
 * 实现类负责将从存储层读取的原始值（通常为字符串）
 * 转换为 SettingDefinition 所声明的目标类型。
 *
 * 每种类型对应一个独立的 Caster 实现，
 * 由 SettingManager 在读取时按 definition.type 匹配并调用。
 *
 * 扩展点：宿主系统可向 Manager 注册自定义 Caster 以支持更多类型。
 */
interface SettingCasterInterface
{
    /**
     * 将原始值转换为目标类型
     *
     * @param  mixed             $value      从存储层读取的原始值
     * @param  SettingDefinition $definition 对应的设置项定义，提供 type / nullable 等上下文
     * @return mixed             转换后的目标类型值
     */
    public function cast(mixed $value, SettingDefinition $definition): mixed;
}
