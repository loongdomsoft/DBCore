<?php

declare(strict_types=1);

namespace DBCore\Setting\Exceptions;

use RuntimeException;

/**
 * 配置项未找到异常
 *
 * 当调用方尝试以"必须存在"语义读取某个配置项，
 * 而该键在存储层实际不存在时抛出本异常。
 *
 * 使用场景示例：
 * - SettingManager::getOrFail() 读取必填配置项
 * - 插件安装时校验必要配置是否已写入
 *
 * 设计说明：
 * 继承 RuntimeException，属于非受检异常，
 * 调用方可按需捕获，也可让框架统一处理并返回 500 响应。
 */
class SettingNotFoundException extends RuntimeException
{
    /**
     * 触发异常的配置键名
     */
    protected string $settingKey;

    /**
     * 根据配置键名构造异常实例
     *
     * @param string          $key      未找到的配置键名
     * @param \Throwable|null $previous 上一层异常，用于异常链追踪
     */
    public function __construct(string $key, ?\Throwable $previous = null)
    {
        $this->settingKey = $key;

        parent::__construct(
            message:  "配置项 [{$key}] 不存在，请先写入该配置项后再读取。",
            code:     0,
            previous: $previous,
        );
    }

    /**
     * 返回触发本异常的配置键名
     */
    public function getSettingKey(): string
    {
        return $this->settingKey;
    }
}
