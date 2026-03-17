<?php

declare(strict_types=1);

namespace DBCore\Audit\DTOs;

/**
 * 审计上下文数据传输对象
 *
 * 承载一次审计日志的操作上下文信息，例如请求来源、客户端标识、
 * 附加元数据等。作为不可变值对象在层间传递，不含业务逻辑。
 *
 * 字段说明：
 * - ipAddress  客户端 IP 地址（IPv4 / IPv6）
 * - userAgent  客户端 User-Agent 字符串
 * - source     操作来源标识，例如 "web" / "api" / "console" / "queue"
 * - extra      附加元数据关联数组，可存放业务层需要记录的补充信息
 *
 * 安全说明：
 * - extra 字段严禁包含密码、Token、密钥等敏感信息，调用方需提前脱敏
 *
 * 设计说明：
 * - 所有属性只读，构造后不可修改，线程安全
 * - 提供 fromRequest() 工厂方法，便于从当前 HTTP 请求快速构建实例
 */
final class AuditContext
{
    /**
     * 构造审计上下文实例
     *
     * @param string|null           $ipAddress 客户端 IP 地址
     * @param string|null           $userAgent 客户端 User-Agent
     * @param string|null           $source    操作来源标识，如 "web"、"api"
     * @param array<string, mixed>  $extra     附加元数据，不含敏感信息
     */
    public function __construct(
        public readonly ?string $ipAddress = null,
        public readonly ?string $userAgent = null,
        public readonly ?string $source    = null,
        public readonly array   $extra     = [],
    ) {}

    /**
     * 从当前 HTTP 请求上下文快速构建实例
     *
     * 适用于 Web / API 请求路径下的审计记录，
     * 自动从 Laravel Request 实例中提取 IP 与 User-Agent。
     *
     * @param  string|null $source      来源标识，默认 "web"
     * @param  array<string, mixed> $extra 附加元数据
     * @return static
     */
    public static function fromRequest(?string $source = 'web', array $extra = []): static
    {
        // 依赖 Laravel 全局 request() 辅助函数，仅在 HTTP 生命周期内有效
        $request = request();

        return new static(
            ipAddress: $request?->ip(),
            userAgent: $request?->userAgent(),
            source:    $source,
            extra:     $extra,
        );
    }

    /**
     * 构建一个表示控制台 / 队列场景的空上下文实例
     *
     * 适用于 Artisan 命令、Job 等非 HTTP 场景下的审计记录。
     *
     * @param  string $source 来源标识，默认 "console"
     * @return static
     */
    public static function fromConsole(string $source = 'console'): static
    {
        return new static(source: $source);
    }

    /**
     * 将上下文序列化为关联数组
     *
     * 适用于日志写入、JSON 存储等场景。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'ip_address' => $this->ipAddress,
            'user_agent' => $this->userAgent,
            'source'     => $this->source,
            'extra'      => $this->extra,
        ];
    }
}
