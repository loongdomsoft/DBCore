<?php

declare(strict_types=1);

namespace DBCore\Auth\Models;

use Illuminate\Database\Eloquent\Model;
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
 * - 实现 AuthenticatableInterface，使其可被 DBCore 认证系统识别
 * - password 字段已加入 $hidden，确保模型序列化时不暴露哈希值
 * - 业务产品（DBShop、DBMall 等）可继承本模型并扩展业务字段，
 *   也可完全使用自己的用户模型并直接实现 AuthenticatableInterface
 * - 表名使用 core_ 前缀，遵循 DBCore 数据库命名规范
 */
class User extends Model implements AuthenticatableInterface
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
     * 设置"记住我" Token 值并持久化
     *
     * @param string $value 新的 remember token
     */
    public function setRememberToken(string $value): void
    {
        // 直接写入属性并保存，跳过 fillable 守护（remember_token 不在 fillable 中）
        $this->attributes['remember_token'] = $value;
        $this->save();
    }
}
