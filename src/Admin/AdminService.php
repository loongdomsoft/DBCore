<?php

declare(strict_types=1);

namespace DBCore\Admin;

/**
 * Admin 模块服务类（占位骨架）
 *
 * 负责后台管理基础设施的统一入口，
 * 包括 Filament Panel 注册、后台菜单动态注入、Panel 级权限挂载等。
 *
 * @deprecated 此类为占位骨架，功能已由 AdminManager 承担。
 *             在 AdminManager 具备完整封装能力后，建议删除此类。
 *             当前保留仅为过渡记录，停止向此类加入新逻辑。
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
