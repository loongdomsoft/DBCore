<?php

namespace DBCore\Filesystem;

/**
 * Filesystem 模块服务类
 *
 * 负责文件系统基础设施的统一入口，提供文件上传策略管理、
 * MIME 类型与大小校验、访问控制、多磁盘适配等能力。
 * 安全规则：上传文件必须经过白名单校验，禁止直接透传外部文件路径。
 *
 * 当前为第一阶段占位骨架，具体能力随模块开发逐步补充。
 */
class FilesystemService
{
    /**
     * 返回模块名称标识
     */
    public function moduleName(): string
    {
        return 'filesystem';
    }
}
