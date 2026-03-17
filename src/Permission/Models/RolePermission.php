<?php

declare(strict_types=1);

namespace DBCore\Permission\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use DBCore\Permission\Enums\PermissionEffect;

/**
 * 角色权限关联 Eloquent 模型
 *
 * 映射 core_role_permissions 数据表，记录角色与权限点之间的分配关系。
 * 作为中间表的显式模型，支持在关联关系上附加授权效果（Allow / Deny）字段，
 * 为"显式拒绝优先"策略提供数据基础。
 *
 * 字段说明：
 * - role_id       角色唯一标识，关联 core_roles.id
 * - permission_id 权限点唯一标识，关联 core_permissions.id
 * - effect        授权效果，对应 PermissionEffect 枚举值，默认 allow
 * - created_at    分配时间
 * - updated_at    最后更新时间
 *
 * 设计说明：
 * - effect 字段支持未来引入"显式拒绝"语义，当前阶段默认全部为 allow
 * - 权限分配操作应通过 PermissionManager 进行，不要在外部直接 create/delete 本模型
 * - 表名使用 core_ 前缀，遵循 DBCore 数据库命名规范
 */
class RolePermission extends Model
{
    /**
     * 数据表名称
     */
    protected $table = 'core_role_permissions';

    /**
     * 允许批量赋值的字段
     *
     * @var list<string>
     */
    protected $fillable = [
        'role_id',
        'permission_id',
        'effect',
    ];

    /**
     * 字段类型转换声明
     *
     * effect 自动转换为 PermissionEffect 枚举实例。
     *
     * @var array<string, string>
     */
    protected $casts = [
        'effect' => PermissionEffect::class,
    ];

    /**
     * 返回所属角色实例
     *
     * @return BelongsTo<Role, RolePermission>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * 返回所关联的权限点实例
     *
     * @return BelongsTo<Permission, RolePermission>
     */
    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class, 'permission_id');
    }
}
