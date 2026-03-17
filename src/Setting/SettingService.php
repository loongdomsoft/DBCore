<?php

declare(strict_types=1);

namespace DBCore\Setting;

/**
 * Setting 模块服务类（占位骨架）
 *
 * 负责系统设置的统一入口，提供键值配置的读写、缓存管理、
 * 分组隔离及后台可视化配置页面接入等能力。
 * 支持 'database' 与 'file' 两种存储驱动，由配置项 dbcore.setting.driver 决定。
 *
 * @deprecated 此类为占位骨架，功能已由 SettingManager 承担。
 *             在 SettingManager 具备完整封装能力后，建议删除此类。
 *             当前保留仅为过渡记录，停止向此类加入新逻辑。
 */
class SettingService
{
    /**
     * 返回模块名称标识
     */
    public function moduleName(): string
    {
        return 'setting';
    }
}

