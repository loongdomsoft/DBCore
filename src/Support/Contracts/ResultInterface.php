<?php

declare(strict_types=1);

namespace DBCore\Support\Contracts;

/**
 * 操作结果契约
 *
 * 约定平台内所有操作结果对象必须实现的方法集合，
 * 确保 Manager、Service、生命周期动作的返回值具备统一结构。
 *
 * 状态值约定（getStatus 返回值）：
 * - "success"  操作成功完成
 * - "failure"  操作执行失败
 * - "skipped"  操作被跳过（幂等/前置条件不满足）
 *
 * 实现类推荐使用 OperationResult，也可在特定模块中扩展。
 */
interface ResultInterface
{
    /**
     * 判断操作是否成功
     */
    public function isSuccess(): bool;

    /**
     * 返回操作状态标识字符串
     *
     * 约定值：success | failure | skipped
     */
    public function getStatus(): string;

    /**
     * 返回操作结果的可读描述信息
     */
    public function getMessage(): string;

    /**
     * 返回操作产出的主体数据
     *
     * @return array<string, mixed>
     */
    public function getData(): array;

    /**
     * 返回操作结果的附加元信息（如耗时、版本、追踪 ID 等）
     *
     * @return array<string, mixed>
     */
    public function getMeta(): array;

    /**
     * 以数组形式返回完整结果结构，适用于日志记录或 API 序列化
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
