<?php

declare(strict_types=1);

namespace DBCore\Permission\Data;

/**
 * 权限判断结果数据对象
 *
 * 以轻量不可变值对象的形式表达一次权限判断的结果。
 * 不耦合具体角色或用户模型，只表达"某个权限码的判断结果"。
 *
 * 字段说明：
 * - permission 被检查的权限码
 * - allowed    是否允许
 * - reason     拒绝原因，可选
 * - metadata   可扩展附加数据
 *
 * 设计说明：
 * - 轻量数据对象，仅承载判断结果
 * - 提供 allowed()、denied() 工厂方法便于构造
 */
final class PermissionCheckResult
{
    /**
     * 构造权限判断结果实例
     *
     * @param string       $permission 被检查的权限码
     * @param bool         $allowed    是否允许
     * @param string|null  $reason     拒绝原因，可选
     * @param array<string,mixed> $metadata 可扩展附加数据
     */
    public function __construct(
        private readonly string $permission,
        private readonly bool $allowed,
        private readonly ?string $reason = null,
        private readonly array $metadata = [],
    ) {}

    /**
     * 工厂方法：创建允许结果
     *
     * @param string       $permission 权限码
     * @param array<string,mixed> $metadata 附加数据
     */
    public static function allowed(string $permission, array $metadata = []): static
    {
        return new static($permission, true, null, $metadata);
    }

    /**
     * 工厂方法：创建拒绝结果
     *
     * @param string       $permission 权限码
     * @param string|null  $reason     拒绝原因，可选
     * @param array<string,mixed> $metadata 附加数据
     */
    public static function denied(string $permission, ?string $reason = null, array $metadata = []): static
    {
        return new static($permission, false, $reason, $metadata);
    }

    /**
     * 返回被检查的权限码
     */
    public function getPermission(): string
    {
        return $this->permission;
    }

    /**
     * 判断是否允许
     */
    public function isAllowed(): bool
    {
        return $this->allowed;
    }

    /**
     * 判断是否拒绝
     */
    public function isDenied(): bool
    {
        return ! $this->allowed;
    }

    /**
     * 返回拒绝原因
     */
    public function getReason(): ?string
    {
        return $this->reason;
    }

    /**
     * 返回可扩展附加数据
     *
     * @return array<string,mixed>
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    /**
     * 将结果序列化为关联数组
     *
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'permission' => $this->permission,
            'allowed'   => $this->allowed,
            'reason'    => $this->reason,
            'metadata'  => $this->metadata,
        ];
    }
}
