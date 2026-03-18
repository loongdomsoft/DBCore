<?php

declare(strict_types=1);

namespace DBCore\Setting\Exceptions;

/**
 * 设置项定义异常
 *
 * 在以下场景抛出：
 * - 注册 SettingDefinitionProviderInterface 时发现 key 重复
 * - 注册的 SettingDefinition 数据不合法（如 key 为空）
 *
 * 继承自 SettingException，可被统一捕获处理。
 */
class SettingDefinitionException extends SettingException
{
    /**
     * 根据重复 key 构造定义冲突异常
     *
     * @param string $key 发生冲突的设置键名
     */
    public static function duplicateKey(string $key): static
    {
        return new static("设置项定义 key [{$key}] 已存在，禁止重复注册。");
    }

    /**
     * 根据非法定义数据构造异常
     *
     * @param string $reason 不合法的原因描述
     */
    public static function invalidDefinition(string $reason): static
    {
        return new static("设置项定义不合法：{$reason}");
    }
}
