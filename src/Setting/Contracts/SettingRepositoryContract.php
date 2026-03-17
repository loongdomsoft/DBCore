<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Setting\Contracts;

/**
 * 配置仓储契约
 *
 * 定义系统配置的读取与写入基础能力，支持多驱动实现。
 */
interface SettingRepositoryContract
{
    /**
     * 获取配置值
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * 设置配置值
     */
    public function set(string $key, mixed $value): void;

    /**
     * 判断配置键是否存在
     */
    public function has(string $key): bool;

    /**
     * 删除配置项
     */
    public function forget(string $key): void;

    /**
     * 获取全部配置
     *
     * @return array<string, mixed>
     */
    public function all(): array;

    /**
     * 批量设置配置
     *
     * @param array<string, mixed> $settings
     */
    public function setMany(array $settings): void;
}
