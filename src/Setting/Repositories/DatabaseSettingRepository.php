<?php

declare(strict_types=1);

namespace DBCore\Setting\Repositories;

use DBCore\Contracts\SettingRepositoryInterface;
use DBCore\Setting\Models\Setting;

/**
 * 基于数据库的系统配置存储实现
 *
 * 实现 SettingRepositoryInterface，以 core_settings 数据表
 * 作为配置项的持久化后端，通过 Setting Eloquent 模型进行读写。
 *
 * 职责边界：
 * - 持久化：CRUD 操作直接映射到数据库表
 * - 请求级内存缓存：当 dbcore.setting.cache_enabled = true 时，
 *   同一请求内对相同键的重复 get() 不再查库，由 $memCache 数组承载
 * - set() / forget() 后同步清除对应键的内存缓存，保证请求内一致性
 * - type 字段用于指导反序列化，set() 时若未传则自动推断基础类型
 * - value 统一以字符串形式存储，读取时按 type 还原为原始类型
 *
 * 注意：$memCache 仅为请求周期级缓存，不跨请求持久化。
 * 跨请求的 Laravel Cache 层（cache_key / cache_ttl）为第三阶段后置能力。
 */
class DatabaseSettingRepository implements SettingRepositoryInterface
{
    /**
     * 请求级内存缓存
     *
     * 键为配置键名，值为 ['exists' => bool, 'value' => mixed] 结构。
     * 仅在 dbcore.setting.cache_enabled = true 时启用。
     *
     * @var array<string, array{exists: bool, value: mixed}>
     */
    protected array $memCache = [];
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
        // 缓存开启且命中内存缓存时直接返回，避免重复查库
        if (config('dbcore.setting.cache_enabled', false) && array_key_exists($key, $this->memCache)) {
            $cached = $this->memCache[$key];
            return $cached['exists'] ? $cached['value'] : $default;
        }

        $record = Setting::query()->where('key', $key)->first();

        if ($record === null) {
            // 缓存"键不存在"结果，避免对同一缺失键重复发出 SELECT
            if (config('dbcore.setting.cache_enabled', false)) {
                $this->memCache[$key] = ['exists' => false, 'value' => null];
            }
            return $default;
        }

        $value = $this->deserialize($record->value, $record->type);

        // 写入内存缓存供当前请求后续调用复用
        if (config('dbcore.setting.cache_enabled', false)) {
            $this->memCache[$key] = ['exists' => true, 'value' => $value];
        }

        return $value;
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

        // 写入后清除内存缓存，确保下次 get() 从库读取最新值
        unset($this->memCache[$key]);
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

        // 删除后同步清除内存缓存，避免缓存命中已删除的键
        unset($this->memCache[$key]);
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
     * 清空当前请求的全部内存缓存
     *
     * 清除后，后续 get() 调用将重新查库，适用于测试环境重置、
     * 强制刷新场景，以及多处变更后需要全量失效的情况。
     */
    public function clearCache(): void
    {
        $this->memCache = [];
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