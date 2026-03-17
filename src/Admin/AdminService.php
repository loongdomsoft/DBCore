<?php

namespace DBCore\Admin;

/**
 * Admin 模块服务类
 *
 * 负责后台管理基础设施的统一入口，
 * 包括 Filament Panel 注册、后台菜单动态注入、Panel 级权限挂载等。
 *
 * 当前为第一阶段占位骨架，具体能力随模块开发逐步补充。
 */
class AdminService
{
    /**
     * 返回模块名称标识
     */
    public function moduleName(): string
    {
        return 'admin';
    }
}
