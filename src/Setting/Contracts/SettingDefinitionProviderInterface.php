<?php

declare(strict_types=1);

namespace DBCore\Setting\Contracts;

use DBCore\Setting\Data\SettingDefinition;
use DBCore\Setting\Data\SettingGroup;

/**
 * 设置定义提供者契约接口
 *
 * 宿主系统（DBShop、DBMall、DBErp）或插件通过实现本接口，
 * 将其拥有的设置分组和设置项定义注入到 SettingManager 中。
 *
 * 注入时机：通常在各模块的 ServiceProvider::boot() 阶段，
 * 调用 SettingManager::registerProvider($this) 完成注册。
 *
 * 约定：
 * - getGroups() 返回 SettingGroup 数组，分组 code 在同作用域内唯一
 * - getDefinitions() 返回 SettingDefinition 数组，key 在全局唯一
 * - 两个方法均可返回空数组（允许只注册分组或只注册定义）
 */
interface SettingDefinitionProviderInterface
{
    /**
     * 返回此 Provider 提供的设置分组列表
     *
     * @return SettingGroup[] 设置分组数组
     */
    public function getGroups(): array;

    /**
     * 返回此 Provider 提供的设置项定义列表
     *
     * @return SettingDefinition[] 设置项定义数组
     */
    public function getDefinitions(): array;
}
