<?php

declare(strict_types=1);

namespace DBCore\Auth\Contracts;

/**
 * 可认证主体契约接口
 *
 * 定义任何可作为认证主体的对象（User、Admin、ApiClient 等）所必须实现的最小能力集。
 * 仅描述身份识别的基础行为，不承载业务权限逻辑。
 *
 * 设计说明：
 * - 保持最小化，避免过度约束具体实现类
 * - 与 Laravel 内置 Authenticatable 契约兼容但独立维护，
 *   目的是保持 DBCore 对 Laravel Auth 组件的可替换性
 * - 多身份体系（用户 / 管理员 / API 客户端）均应实现本接口
 */
interface AuthenticatableInterface
{
    /**
     * 返回认证主体的唯一标识键名
     *
     * 通常返回 "id"，特殊主体可返回如 "uuid"、"token" 等。
     *
     * @return string 主键字段名
     */
    public function getAuthIdentifierName(): string;

    /**
     * 返回认证主体的唯一标识值
     *
     * 与 getAuthIdentifierName() 对应的字段值，用于在 Session / Token 中持久化身份。
     *
     * @return int|string|null 主体唯一标识值
     */
    public function getAuthIdentifier(): int|string|null;

    /**
     * 返回认证主体用于认证校验的密码哈希值
     *
     * 返回存储在持久层的哈希密码，用于与登录凭证对比校验。
     * 无密码认证场景（如 Token 专用主体）可返回 null。
     *
     * @return string|null 密码哈希值
     */
    public function getAuthPassword(): ?string;

    /**
     * 返回"记住我"功能使用的 Token 值
     *
     * 用于持久化登录态的 remember_token 字段值。
     * 不支持"记住我"的实现类可返回 null。
     *
     * @return string|null remember token 值
     */
    public function getRememberToken(): ?string;

    /**
     * 设置"记住我"Token 值
     *
     * 当用户选择"记住我"登录时，由认证提供者调用以更新持久化 token。
     *
     * 方法签名故意与 Laravel {@see \Illuminate\Auth\Authenticatable::setRememberToken}
     * 保持一致（参数无类型、无返回类型），以便具体模型可继承
     * {@see \Illuminate\Foundation\Auth\User} 同时实现本接口，避免 PHP 报「与父类不兼容」。
     *
     * @param  mixed  $value  新的 remember token（框架侧通常为字符串）
     */
    public function setRememberToken($value);
}
