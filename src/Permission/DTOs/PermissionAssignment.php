<?php

declare(strict_types=1);

namespace DBCore\Permission\DTOs;

use DBCore\Permission\Enums\PermissionEffect;

/**
 * 权限分配数据传输对象
 *
 * 描述一次权限或角色的分配关系，以不可变值对象形式在层间传递。
 * 可表示以下三种分配场景：
 * - 角色分配给主体（role → subject）
 * - 权限分配给角色（permission → role）
 * - 权限直接分配给主体（permission → subject，可选扩展场景）
 *
 * 字段说明：
 * - subjectType   被分配对象类型，例如 "user"、"role"
 * - subjectId     被分配对象的唯一标识
 * - objectType    分配内容类型，例如 "role"、"permission"
 * - objectName    分配内容标识名称，例如角色 slug 或权限标识
 * - effect        授权效果，默认为 Allow
 * - guard         guard 名称，null 使用默认 guard
 *
 * 设计说明：
 * - 与模型层解耦，只传递标识信息，不传递 Model 实例
 * - 可扩展 validFrom / validUntil 字段实现时效性权限
 */
final class PermissionAssignment
{
    /**
     * 构造权限分配 DTO
     *
     * @param string            $subjectType 被分配对象类型，例如 "user"
     * @param int|string        $subjectId   被分配对象唯一标识
     * @param string            $objectType  分配内容类型，例如 "role"、"permission"
     * @param string            $objectName  分配内容标识名称
     * @param PermissionEffect  $effect      授权效果，默认 Allow
     * @param string|null       $guard       guard 名称，null 使用默认
     */
    public function __construct(
        public readonly string           $subjectType,
        public readonly int|string       $subjectId,
        public readonly string           $objectType,
        public readonly string           $objectName,
        public readonly PermissionEffect $effect = PermissionEffect::Allow,
        public readonly ?string          $guard  = null,
    ) {}

    /**
     * 工厂方法：构建"角色分配给用户"的分配记录
     *
     * @param  int|string  $userId   用户唯一标识
     * @param  string      $roleName 角色标识名称
     * @param  string|null $guard    guard 名称
     * @return static
     */
    public static function roleToUser(int|string $userId, string $roleName, ?string $guard = null): static
    {
        return new static(
            subjectType: 'user',
            subjectId:   $userId,
            objectType:  'role',
            objectName:  $roleName,
            effect:      PermissionEffect::Allow,
            guard:       $guard,
        );
    }

    /**
     * 工厂方法：构建"权限分配给角色"的分配记录
     *
     * @param  string      $roleName       角色标识名称
     * @param  string      $permissionName 权限标识，格式：module.resource.action
     * @param  PermissionEffect $effect    授权效果，默认 Allow
     * @param  string|null $guard          guard 名称
     * @return static
     */
    public static function permissionToRole(
        string $roleName,
        string $permissionName,
        PermissionEffect $effect = PermissionEffect::Allow,
        ?string $guard = null,
    ): static {
        return new static(
            subjectType: 'role',
            subjectId:   $roleName,
            objectType:  'permission',
            objectName:  $permissionName,
            effect:      $effect,
            guard:       $guard,
        );
    }

    /**
     * 将分配记录序列化为关联数组
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'subject_type' => $this->subjectType,
            'subject_id'   => $this->subjectId,
            'object_type'  => $this->objectType,
            'object_name'  => $this->objectName,
            'effect'       => $this->effect->value,
            'guard'        => $this->guard,
        ];
    }
}
