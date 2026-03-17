<?php

declare(strict_types=1);

namespace DBCore\Setting\Repositories;

use DBCore\Contracts\SettingRepositoryInterface;
use DBCore\Setting\Models\Setting;

/**
 * 基于数据库的系统配置存储实现
 *
 * 实现 SettingRepositoryInterface，以 dbcore_settings 数据表
 * 作为配置项的持久化后端，通过 Setting Eloquent 模型进行读写。
 *
 * 职责边界：
 * - 只负责数据持久化（CRUD），不负责缓存和业务逻辑
 * - type 字段用于指导反序列化，set() 时若未传则自动推断基础类型
 * - value 统一以字符串形式存储，读取时按 type 还原为原始类型
 */
class DatabaseSettingRepository implements SettingRepositoryInterface
{
    /**
     * 读取指定键的配置值
     *
     * 键不存在时返回 $default 默认值。
     * 读取结果按 type 字段自动反序列化。
     *
     * @param  string $key     配置键名
     * @param  mixed  $default 键不存在时返回的默认值
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $record = Setting::query()->where('key', $key)->first();

        if ($record === null) {
            return $default;
        }

        return $this->deserialize($record->value, $record->type);
    }

    /**
     * 写入或更新指定键的配置值
     *
     * 以 updateOrCreate 语义操作：键存在则更新，不存在则插入。
     * 若 $type 为 null，自动推断基础类型（string / int / bool / json）。
     *
     * @param string      $key   配置键名
     * @param mixed       $value 配置值，复杂类型（数组）序列化为 JSON 字符串存储
     * @param string|null $type  类型提示，为 null 时自动推断
     */
    public function set(string $key, mixed $value, ?string $type = null): void
    {
        $resolvedType = $type ?? $this->inferType($value);
        $serialized   = $this->serialize($value);

        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $serialized, 'type' => $resolvedType],
        );
    }

    /**
     * 判断指定键是否存在
     *
     * @param string $key 配置键名
     */
    public function has(string $key): bool
    {
        return Setting::query()->where('key', $key)->exists();
    }

    /**
     * 删除指定键的配置项
     *
     * 键不存在时静默忽略，不抛出异常。
     *
     * @param string $key 配置键名
     */
    public function forget(string $key): void
    {
        Setting::query()->where('key', $key)->delete();
    }

    /**
     * 返回配置项的扁平快照，格式为 key => value
     *
     * 传入 $prefix 时仅返回键名以该前缀开头的条目，
     * 利用数据库 LIKE 过滤，避免全表加载后在内存中筛选。
     * 所有值已按 type 完成反序列化，可直接使用。
     *
     * @param  string|null         $prefix 键名前缀（可选），例如 "mail."
     * @return array<string, mixed>
     */
    public function all(?string $prefix = null): array
    {
        $query = Setting::query();

        if ($prefix !== null) {
            // 使用数据库 LIKE 过滤，避免全量加载
            $query->where('key', 'like', addcslashes($prefix, '%_\\') . '%');
        }

        return $query
            ->get()
            ->mapWithKeys(fn (Setting $record): array => [
                $record->key => $this->deserialize($record->value, $record->type),
            ])
            ->all();
    }

    /**
     * 清除缓存（此实现无缓存层，空操作）
     *
     * 实现接口契约，供替换驱动时上层代码无感知调用。
     */
    public function clearCache(): void
    {
        // 纯数据库实现无缓存层，此处为空操作
    }

    /**
     * 根据 PHP 值的原生类型推断配置类型标识
     *
     * 推断规则（按优先级）：
     * - bool   'bool'
     * - int    'int'
     * - array  'json'
     * - 其他   'string'
     *
     * @param  mixed  $value 待推断的原始值
     * @return string 类型标识
     */
    private function inferType(mixed $value): string
    {
        if (is_bool($value)) {
            return 'bool';
        }

        if (is_int($value)) {
            return 'int';
        }

        if (is_array($value)) {
            return 'json';
        }

        return 'string';
    }

    /**
     * 将配置值序列化为数据库可存储的字符串
     *
     * - array   JSON 字符串
     * - bool    '1' / '0'
     * - 其他    (string) 强转
     *
     * @param  mixed  $value 原始配置值
     * @return string
     */
    private function serialize(mixed $value): string
    {
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return (string) $value;
    }

    /**
     * 按 type 将数据库原始字符串反序列化为对应 PHP 类型
     *
     * - 'int'   (int)
     * - 'bool'  '1' 或 'true' 视为 true，其余为 false
     * - 'json'  json_decode 为数组
     * - 其他    原样返回字符串
     *
     * @param  string|null $raw  数据库中的原始字符串
     * @param  string|null $type 类型标识
     * @return mixed
     */
    private function deserialize(?string $raw, ?string $type): mixed
    {
        if ($raw === null) {
            return null;
        }

        return match ($type) {
            'int'  => (int) $raw,
            'bool' => $raw === '1' || $raw === 'true',
            'json' => json_decode($raw, true, 512, JSON_THROW_ON_ERROR),
            default => $raw,
        };
    }
}