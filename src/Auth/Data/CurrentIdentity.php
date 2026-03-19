<?php

declare(strict_types=1);

namespace DBCore\Auth\Data;

/**
 * 当前后台身份数据对象
 *
 * 以轻量不可变值对象的形式表达"当前是谁"这一最小身份信息。
 * 不注入 Laravel User 模型实例，仅承载身份展示所需的基础字段。
 *
 * 字段说明：
 * - id        认证主体唯一标识值；null 表示未认证
 * - name      显示名称，可选
 * - email     邮箱，可选
 * - guard     认证守卫名称，例如 "web"、"admin"
 * - provider  认证提供者标识，例如 "users"
 * - metadata  可扩展附加数据，用于插件或扩展传递自定义信息
 *
 * 设计说明：
 * - 仅表达当前身份，不承载业务逻辑
 * - 与 AuthContext 互补：AuthContext 侧重会话状态，CurrentIdentity 侧重身份展示
 */
final class CurrentIdentity
{
    /**
     * 构造当前身份实例
     *
     * @param int|string|null $id       认证主体唯一标识值，未认证为 null
     * @param string|null     $name     显示名称，可选
     * @param string|null     $email    邮箱，可选
     * @param string|null     $guard    guard 名称，可选
     * @param string|null     $provider 认证提供者标识，可选
     * @param array<string,mixed> $metadata 可扩展附加数据
     */
    public function __construct(
        private readonly int|string|null $id,
        private readonly ?string $name = null,
        private readonly ?string $email = null,
        private readonly ?string $guard = null,
        private readonly ?string $provider = null,
        private readonly array $metadata = [],
    ) {}

    /**
     * 返回认证主体唯一标识值
     */
    public function getId(): int|string|null
    {
        return $this->id;
    }

    /**
     * 返回显示名称
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * 返回邮箱
     */
    public function getEmail(): ?string
    {
        return $this->email;
    }

    /**
     * 返回 guard 名称
     */
    public function getGuard(): ?string
    {
        return $this->guard;
    }

    /**
     * 返回认证提供者标识
     */
    public function getProvider(): ?string
    {
        return $this->provider;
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
     * 判断当前身份是否已认证
     *
     * id 非 null 时视为已认证。
     */
    public function isAuthenticated(): bool
    {
        return $this->id !== null;
    }

    /**
     * 将身份序列化为关联数组
     *
     * 适用于日志记录或调试输出，不含敏感字段。
     *
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'id'       => $this->id,
            'name'     => $this->name,
            'email'    => $this->email,
            'guard'    => $this->guard,
            'provider' => $this->provider,
            'metadata' => $this->metadata,
        ];
    }
}
