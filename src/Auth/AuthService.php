<?php

declare(strict_types=1);

namespace DBCore\Auth;

/**
 * Auth 模块服务类（占位骨架）
 *
 * 负责认证基础设施的统一入口，
 * 包括登录、登出、Token 签发与校验、多守卫管理等能力。
 *
 * @deprecated 此类为占位骨架，功能已由 AuthManager 承担。
 *             在 AuthManager 具备完整封装能力后，建议删除此类。
 *             当前保留仅为过渡记录，停止向此类加入新逻辑。
 */
class AuthService
{
    /**
     * 返回模块名称标识
     */
    public function moduleName(): string
    {
        return 'auth';
    }
}
