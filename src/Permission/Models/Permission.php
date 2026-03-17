<?php

declare(strict_types=1);

namespace DBCore\Permission\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use DBCore\Permission\Enums\PermissionEffect;

/**
 * 权限点 Eloquent 模型
 *
 * 映射 core_permissions 数据表，代表系统中一个已注册的权限标识。
 * 权限点通过 RolePermission 关联表归属于一个或多个角色。
 *
 * 字段说明：
 * - name        权限标识（唯一），建议格式：module.resource.action，
 *               例如 "core.plugin.enable"、"core.setting.update"
 * - display_name 权限显示名称（中文可读名），例如 "启用插件"
 * - guard_name   归属的 guard 名称，例如 "web"
 * - module      所属模块标识，例如 "plugin"、"setting"，便于分组展示
 * - description  权限描述，可选
 * - created_at   记录创建时间
 * - updated_at   记录最后更新时间
 *
 * 设计说明：
 * - 权限点由各模块或插件在 ServiceProvider / boot() 阶段注册，不要手动插入
 * - 本模型只作为数据载体，授权判断逻辑由 PermissionChecker 负责
 * - 表名使用 core_ 前缀，遵循 DBCore 数据库命名规范
 */
class Permission extends Model
{
    /**
     * 数据表名称
     */
    protected $table = 'core_permissions';

    /**
     * 允许批量赋值的字段
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'display_name',
        'guard_name',
        'module',
        'description',
    ];

    /**
     * 返回拥有本权限点的角色集合（多对多）
     *
     * 通过 core_role_permissions 中间表关联。
     *
     * @return BelongsToMany<Role>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'core_role_permissions',
            'permission_id',
            'role_id',
        );
    }
}
