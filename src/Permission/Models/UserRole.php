<?php

declare(strict_types=1);

namespace DBCore\Permission\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 用户角色关联 Eloquent 模型
 *
 * 映射 core_user_roles 数据表，记录用户与角色之间的多对多分配关系。
 * 作为中间表的显式模型，便于在分配关系上扩展额外属性（如有效期、分配来源等）。
 *
 * 字段说明：
 * - user_id     用户唯一标识（多态主体 ID）
 * - user_type   用户主体类型，支持多态（默认为 User 模型类名）
 * - role_id     角色唯一标识，关联 core_roles.id
 * - guard_name  归属的 guard 名称
 * - created_at  分配时间
 * - updated_at  最后更新时间
 *
 * 设计说明：
 * - 采用多态 user_type / user_id 字段，支持多身份体系（用户 / 管理员）
 * - 权限分配操作应通过 PermissionManager 进行，不要在外部直接 create/delete 本模型
 * - 表名使用 core_ 前缀，遵循 DBCore 数据库命名规范
 */
class UserRole extends Model
{
    /**
     * 数据表名称
     */
    protected $table = 'core_user_roles';

    /**
     * 允许批量赋值的字段
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'user_type',
        'role_id',
        'guard_name',
    ];

    /**
     * 返回分配的角色实例
     *
     * @return BelongsTo<Role, UserRole>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }
}
