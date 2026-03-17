<?php

declare(strict_types=1);

namespace DBCore\Permission\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * 角色 Eloquent 模型
 *
 * 映射 core_roles 数据表，代表系统中一个命名角色。
 * 角色是权限集合的载体，通过 RolePermission 关联表持有若干权限点，
 * 并可通过 UserRole 关联表分配给用户。
 *
 * 字段说明：
 * - name        角色标识名称（slug），唯一，建议格式：snake_case，例如 "super_admin"
 * - display_name 角色显示名称（中文可读名），例如 "超级管理员"
 * - guard_name   归属的 guard 名称，例如 "web"、"api"
 * - description  角色描述，可选
 * - created_at   记录创建时间
 * - updated_at   记录最后更新时间
 *
 * 设计说明：
 * - 本模型只是数据载体，授权判断逻辑由 PermissionChecker 负责
 * - 内置 permissions() 关联，便于查询该角色拥有的权限点
 * - 表名使用 core_ 前缀，遵循 DBCore 数据库命名规范
 */
class Role extends Model
{
    /**
     * 数据表名称
     */
    protected $table = 'core_roles';

    /**
     * 允许批量赋值的字段
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'display_name',
        'guard_name',
        'description',
    ];

    /**
     * 返回该角色拥有的权限点集合（多对多）
     *
     * 通过 core_role_permissions 中间表关联。
     *
     * @return BelongsToMany<Permission>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'core_role_permissions',
            'role_id',
            'permission_id',
        );
    }
}
