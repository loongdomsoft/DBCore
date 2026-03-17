<?php

declare(strict_types=1);

namespace DBCore\Audit\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 审计日志 Eloquent 模型
 *
 * 映射 core_audit_logs 数据表，代表系统中一条操作审计记录。
 * 表结构由 2026_03_17_000003_create_core_audit_logs_table 迁移文件定义。
 *
 * 字段说明：
 * - user_id        操作用户 ID，为 null 时表示系统自动操作
 * - action         操作标识，格式：module.resource.operation
 * - auditable_type 被操作对象的类型标识（多态）
 * - auditable_id   被操作对象的 ID（多态）
 * - old_values     操作前字段快照（JSON），不含敏感字段
 * - new_values     操作后字段快照（JSON），不含敏感字段
 * - ip_address     操作者客户端 IP 地址
 * - user_agent     操作者客户端 User-Agent
 * - created_at     记录创建时间
 * - updated_at     记录最后更新时间
 *
 * 设计说明：
 * - 本模型只作为数据持久化载体，不承载审计查询或分析逻辑
 * - 所有写入操作应通过 DatabaseAuditLogger 进行，不要在外部直接 create/save
 * - 审计日志通常只追加不修改，禁止在业务层直接 update 本模型
 */
class AuditLog extends Model
{
    /**
     * 数据表名称
     */
    protected $table = 'core_audit_logs';

    /**
     * 允许批量赋值的字段
     *
     * old_values / new_values 以 JSON 形式存储，
     * 模型层通过 casts 自动完成序列化/反序列化。
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'action',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    /**
     * 字段类型转换声明
     *
     * old_values / new_values 自动转换为数组，方便上层直接读取。
     * user_id / auditable_id 不在此处强制转换，保留 null 兼容性。
     *
     * @var array<string, string>
     */
    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'user_id'    => 'integer',
    ];
}
