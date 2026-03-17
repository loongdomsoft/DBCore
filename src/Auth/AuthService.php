<?php

namespace DBCore\Auth;

/**
 * Auth 模块服务类
 *
 * 负责认证基础设施的统一入口，
 * 包括登录、登出、Token 签发与校验、多守卫管理等能力。
 *
 * 当前为第一阶段占位骨架，具体能力随模块开发逐步补充。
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
