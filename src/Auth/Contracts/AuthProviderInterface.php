<?php

declare(strict_types=1);

namespace DBCore\Auth\Contracts;

use DBCore\Auth\DTOs\LoginCredentials;

/**
 * 认证提供者契约接口
 *
 * 定义 DBCore Auth 模块中各认证提供者必须遵循的标准契约。
 * 每个提供者实现封装一种具体的认证策略（如 Eloquent 数据库认证、
 * Token 认证、LDAP 认证等），通过统一接口暴露给 AuthManager 调用。
 *
 * 设计说明：
 * - 内置 EloquentAuthProvider 面向数据库用户表场景
 * - 新增认证策略只需实现本接口并向 AuthManager 注册，无需修改核心代码
 * - 与 Laravel Guard 概念解耦，聚焦于"如何查找并验证主体"
 */
interface AuthProviderInterface
{
    /**
     * 尝试使用给定凭证认证，成功则返回认证主体
     *
     * 实现类负责根据 LoginCredentials 在持久层查找主体，
     * 再校验密码/Token 等凭证，返回认证主体实例（成功）或 null（失败）。
     *
     * @param  LoginCredentials $credentials 登录凭证 DTO
     * @return AuthenticatableInterface|null 认证成功返回主体，失败返回 null
     */
    public function attempt(LoginCredentials $credentials): ?AuthenticatableInterface;

    /**
     * 根据唯一标识值检索认证主体
     *
     * 通常用于从 Session / Token 中还原已认证用户。
     *
     * @param  int|string $identifier 主体唯一标识值
     * @return AuthenticatableInterface|null 找到则返回主体，否则返回 null
     */
    public function retrieveById(int|string $identifier): ?AuthenticatableInterface;

    /**
     * 根据唯一标识与 remember token 检索认证主体
     *
     * 用于"记住我"持久化登录态的还原，需同时校验 token 有效性。
     *
     * @param  int|string $identifier 主体唯一标识值
     * @param  string     $token      remember token 值
     * @return AuthenticatableInterface|null 校验通过返回主体，否则返回 null
     */
    public function retrieveByToken(int|string $identifier, string $token): ?AuthenticatableInterface;

    /**
     * 更新认证主体的 remember token
     *
     * 当用户选择"记住我"登录或退出时，由认证层调用以刷新持久化 token。
     *
     * @param  AuthenticatableInterface $user  认证主体
     * @param  string                   $token 新的 remember token
     * @return void
     */
    public function updateRememberToken(AuthenticatableInterface $user, string $token): void;

    /**
     * 返回当前提供者支持的 guard 名称标识
     *
     * 用于 AuthManager 在多提供者场景下路由到正确的实现。
     * 例如返回 "web"、"api"、"admin"。
     *
     * @return string guard 名称标识
     */
    public function guardName(): string;
}
