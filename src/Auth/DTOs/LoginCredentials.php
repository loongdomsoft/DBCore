<?php

declare(strict_types=1);

namespace DBCore\Auth\DTOs;

/**
 * 登录凭证数据传输对象
 *
 * 封装一次登录请求中的用户身份凭证，以不可变值对象形式在层间传递。
 * 仅描述"用什么凭证尝试登录"，不含认证逻辑。
 *
 * 字段说明：
 * - identity  身份标识，通常为用户名、邮箱或手机号，格式由具体认证提供者决定
 * - password  明文密码，认证提供者负责与持久层哈希值对比校验
 * - remember  是否"记住我"，控制会话持久化策略
 * - guard     目标 guard 名称，用于 AuthManager 路由到正确的认证提供者；
 *             null 表示使用默认 guard
 *
 * 安全说明：
 * - password 字段为明文，严禁写入日志、审计记录或任何持久化存储
 * - 本 DTO 只在认证调用链内传递，不应跨越请求边界序列化
 */
final class LoginCredentials
{
    /**
     * 构造登录凭证 DTO
     *
     * @param string      $identity 身份标识，如用户名 / 邮箱 / 手机号
     * @param string      $password 明文密码，严禁记录到日志
     * @param bool        $remember 是否启用"记住我"
     * @param string|null $guard    目标 guard 名称，null 使用默认 guard
     */
    public function __construct(
        public readonly string  $identity,
        public readonly string  $password,
        public readonly bool    $remember = false,
        public readonly ?string $guard    = null,
    ) {}

    /**
     * 工厂方法：从关联数组构建凭证实例
     *
     * 适用于从 HTTP 请求数组快速构建的场景，
     * 注意：array 来源须已通过 FormRequest 验证，不要直接传入原始用户输入。
     *
     * @param  array<string, mixed> $data 包含 identity、password 的关联数组
     * @return static
     */
    public static function fromArray(array $data): static
    {
        return new static(
            identity: (string) ($data['identity'] ?? ''),
            password: (string) ($data['password'] ?? ''),
            remember: (bool) ($data['remember'] ?? false),
            guard:    isset($data['guard']) ? (string) $data['guard'] : null,
        );
    }

    /**
     * 返回不含 password 的安全数组表示
     *
     * 用于日志记录或调试输出，确保明文密码不被泄露。
     *
     * @return array<string, mixed>
     */
    public function toSafeArray(): array
    {
        return [
            'identity' => $this->identity,
            'remember' => $this->remember,
            'guard'    => $this->guard,
            // 密码字段在安全数组中不暴露
        ];
    }
}
