<?php

declare(strict_types=1);

namespace DBCore\Filesystem;

/**
 * Filesystem 模块服务类（占位骨架）
 *
 * 负责文件系统基础设施的统一入口，提供文件上传策略管理、
 * MIME 类型与大小校验、访问控制、多磁盘适配等能力。
 * 安全规则：上传文件必须经过白名单校验，禁止直接透传外部文件路径。
 *
 * @deprecated 此类为占位骨架，功能已由 FilesystemManager 承担。
 *             在 FilesystemManager 具备完整封装能力后，建议删除此类。
 *             当前保留仅为过渡记录，停止向此类加入新逻辑。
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
