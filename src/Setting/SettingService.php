<?php

namespace DBCore\Setting;

/**
 * Setting 模块服务类
 *
 * 负责系统设置的统一入口，提供键值配置的读写、缓存管理、
 * 分组隔离及后台可视化配置页面接入等能力。
 * 支持 'database' 与 'file' 两种存储驱动，由配置项 dbcore.setting.driver 决定。
 *
 * 当前为第一阶段占位骨架，具体能力随模块开发逐步补充。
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
