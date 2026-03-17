<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Support\Context;

/**
 * 请求上下文
 *
 * 提供贯穿请求生命周期的上下文数据传递能力，
 * 可存储当前租户、用户、语言等运行时上下文信息。
 */
class RequestContext
{
    /**
     * 上下文数据容器
     *
     * @var array<string, mixed>
     */
    protected array $data = [];

    /**
     * 设置上下文键值
     */
    public function set(string $key, mixed $value): static
    {
        $this->data[$key] = $value;

        return $this;
    }

    /**
     * 获取上下文值
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    /**
     * 判断键是否存在
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    /**
     * 删除上下文键
     */
    public function forget(string $key): static
    {
        unset($this->data[$key]);

        return $this;
    }

    /**
     * 获取全部上下文数据
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->data;
    }

    /**
     * 清空上下文数据
     */
    public function flush(): static
    {
        $this->data = [];

        return $this;
    }
}
