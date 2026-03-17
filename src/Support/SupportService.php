<?php

namespace DBCore\Support;

/**
 * Support 模块服务类
 *
 * 负责提供 DBCore 基础支撑能力的统一入口，
 * 包括全局 helpers、宏注册、公共 trait 挂载等横切关注点。
 *
 * 当前为第一阶段占位骨架，具体能力随模块开发逐步补充。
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
