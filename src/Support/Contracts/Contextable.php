<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Support\Contracts;

/**
 * 可上下文感知接口
 *
 * 实现该接口的对象可以感知并传递请求上下文信息。
 */
interface Contextable
{
    /**
     * 获取上下文数据
     *
     * @return array<string, mixed>
     */
    public function getContext(): array;

    /**
     * 设置上下文数据
     *
     * @param array<string, mixed> $context
     */
    public function setContext(array $context): void;
}
