<?php

declare(strict_types=1);

namespace DBCore\Auth\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use DBCore\Auth\Contracts\AuthenticatableInterface;

/**
 * 基础用户 Eloquent 模型骨架
 *
 * 映射 core_users 数据表，作为 DBCore Auth 模块的默认认证主体模型。
 * 本模型只包含认证所必需的最小字段，不加入任何业务域字段。
 *
 * 字段说明：
 * - name           显示名称
 * - email          邮箱，用于认证身份标识
 * - password       密码哈希值，严禁在任何输出中暴露
 * - remember_token "记住我"持久化 Token
 * - created_at     记录创建时间
 * - updated_at     记录最后更新时间
 *
 * 设计说明：
 * - 继承 Illuminate\Foundation\Auth\User，原生满足 Laravel Guard 体系所需的
 *   Authenticatable / Authorizable / CanResetPassword 契约，使 auth() 可正确识别本模型
 * - 同时实现 AuthenticatableInterface，保持 DBCore Auth 适配层的类型约束
 * - 显式覆写所有认证方法，提供明确 PHP 类型声明（trait 方法无显式返回类型）
 * - password 字段已加入 $hidden，确保模型序列化时不暴露哈希值
 * - 业务产品（DBShop、DBMall 等）可继承本模型并扩展业务字段，
 *   也可完全使用自己的用户模型并实现 AuthenticatableInterface
 * - 表名使用 core_ 前缀，遵循 DBCore 数据库命名规范
 */
class User extends Authenticatable implements AuthenticatableInterface
{
    /**
     * 数据表名称
     */
    protected $table = 'core_users';

    /**
     * 允许批量赋值的字段
     *
     * password 字段在此允许批量赋值，但调用方必须确保传入的是已哈希值。
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * 序列化时隐藏的字段
     *
     * 确保密码哈希与 remember_token 不会通过 toArray() / toJson() 泄露。
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * 字段类型转换声明
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    // -----------------------------------------------------------------------
    // AuthenticatableInterface 实现
    // -----------------------------------------------------------------------

    /**
     * 返回认证主键字段名
     */
    public function getAuthIdentifierName(): string
    {
        return $this->getKeyName();
    }

    /**
     * 返回认证主键值
     */
    public function getAuthIdentifier(): int|string|null
    {
        $key = $this->getKey();

        return is_int($key) || is_string($key) ? $key : null;
    }

    /**
     * 返回存储的密码哈希值
     *
     * 仅供认证提供者内部使用，严禁暴露给上层业务。
     */
    public function getAuthPassword(): ?string
    {
        // 直接访问属性，避免触发 $hidden 过滤
        return $this->attributes['password'] ?? null;
    }

    /**
     * 返回"记住我" Token 值
     */
    public function getRememberToken(): ?string
    {
        return $this->attributes['remember_token'] ?? null;
    }

    /**
     * 设置"记住我" Token 值
     *
     * 仅更新内存属性，不主动调用 save()。
     * Laravel SessionGuard 在调用本方法后会通过 updateRememberToken() 统一持久化，
     * 避免 save() 被重复触发。
     *
     * 签名须与 {@see \Illuminate\Auth\Authenticatable::setRememberToken} 一致（不可收窄参数类型），
     * 否则在 PHP 8.2+ 与 Laravel 11 下会触发 fatal。
     *
     * @param  mixed  $value  新的 remember token（框架传入字符串）
     */
    public function setRememberToken($value)
    {
        // 直接写入属性，跳过 fillable 守护（remember_token 不在 fillable 中）
        $this->attributes['remember_token'] = $value;
    }
}
