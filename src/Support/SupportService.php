<?php

declare(strict_types=1);

namespace DBCore\Support;

/**
 * Support 模块服务类（占位骨架）
 *
 * 负责提供 DBCore 基础支撑能力的统一入口，
 * 包括全局 helpers、宏注册、公共 trait 挂载等横切关注点。
 *
 * @deprecated 此类为占位骨架，功能已由 SupportManager 承担。
 *             在 SupportManager 具备完整封装能力后，建议删除此类。
 *             当前保留仅为过渡记录，停止向此类加入新逻辑。
 */
class SupportService
{
    /**
     * 返回模块名称标识
     */
    public function moduleName(): string
    {
        return 'support';
    }
}
