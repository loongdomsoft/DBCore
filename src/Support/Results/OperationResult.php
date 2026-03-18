<?php

declare(strict_types=1);

namespace DBCore\Support\Results;

use DBCore\Support\Contracts\ResultInterface;

/**
 * 平台统一操作结果对象
 *
 * 作为 DBCore 所有 Manager 操作、生命周期动作的标准返回值，
 * 确保调用方获得结构一致、语义清晰的执行结果。
 *
 * 状态值约定：
 * - "success"  操作成功完成
 * - "failure"  操作执行失败
 * - "skipped"  操作被跳过（已是目标状态或前置条件不满足）
 *
 * 推荐通过静态工厂方法构造实例：
 *   OperationResult::success('安装成功', ['version' => '1.0'])
 *   OperationResult::failure('配置缺失')
 *   OperationResult::skipped('插件已启用，跳过')
 *
 * 设计原则：
 * - 保持简单稳定，不加入魔术方法或复杂链式调用
 * - data 承载操作产出的主体数据
 * - meta 承载附加元信息（如耗时、版本、追踪 ID）
 */
class OperationResult implements ResultInterface
{
    /**
     * 构造操作结果实例
     *
     * @param bool                  $success 操作是否成功
     * @param string                $status  状态标识：success | failure | skipped
     * @param string                $message 可读描述信息
     * @param array<string, mixed>  $data    操作产出的主体数据
     * @param array<string, mixed>  $meta    附加元信息
     */
    public function __construct(
        protected readonly bool   $success,
        protected readonly string $status = 'success',
        protected readonly string $message = '',
        protected readonly array  $data = [],
        protected readonly array  $meta = [],
    ) {}

    /**
     * 构造一个"成功"结果
     *
     * @param string                $message 可读描述信息
     * @param array<string, mixed>  $data    操作产出数据
     * @param array<string, mixed>  $meta    附加元信息
     */
    public static function success(string $message = '', array $data = [], array $meta = []): static
    {
        return new static(true, 'success', $message, $data, $meta);
    }

    /**
     * 构造一个"失败"结果
     *
     * @param string                $message 失败原因描述
     * @param array<string, mixed>  $data    失败时的上下文数据（可选）
     * @param array<string, mixed>  $meta    附加元信息
     */
    public static function failure(string $message = '', array $data = [], array $meta = []): static
    {
        return new static(false, 'failure', $message, $data, $meta);
    }

    /**
     * 构造一个"跳过"结果
     *
     * 适用于幂等操作：目标状态已满足，无需重复执行。
     *
     * @param string                $message 跳过原因描述
     * @param array<string, mixed>  $data    跳过时的上下文数据（可选）
     * @param array<string, mixed>  $meta    附加元信息
     */
    public static function skipped(string $message = '', array $data = [], array $meta = []): static
    {
        // skipped 语义上不计为失败，因此 success 为 true
        return new static(true, 'skipped', $message, $data, $meta);
    }

    /**
     * 判断操作是否成功
     */
    public function isSuccess(): bool
    {
        return $this->success;
    }

    /**
     * 返回操作状态标识字符串
     */
    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * 返回操作结果的可读描述信息
     */
    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * 返回操作产出的主体数据
     *
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * 返回操作结果的附加元信息
     *
     * @return array<string, mixed>
     */
    public function getMeta(): array
    {
        return $this->meta;
    }

    /**
     * 以数组形式返回完整结果结构
     *
     * 适用于日志记录或 API 序列化。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'status'  => $this->status,
            'message' => $this->message,
            'data'    => $this->data,
            'meta'    => $this->meta,
        ];
    }
}
