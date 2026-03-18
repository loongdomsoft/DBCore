<?php

declare(strict_types=1);

namespace DBCore\Support\Contracts;

/**
 * 上下文对象契约
 *
 * 约定平台内所有上下文值对象（Context）必须实现的公共能力。
 *
 * 上下文对象特征：
 * - 不可变（immutable）值对象
 * - 只封装运行时元信息，不承载业务逻辑
 * - 可序列化为数组，用于日志记录或透传
 *
 * 已有实现：AppContext、ModuleContext
 */
interface ContextInterface
{
    /**
     * 以数组形式返回上下文快照
     *
     * 用于日志记录、调试输出或跨模块透传。
     * 实现类应确保返回值只包含安全的元数据，不含敏感信息。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
