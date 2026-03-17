<?php

declare(strict_types=1);

namespace DBCore\Setting\Repositories;

use DBCore\Contracts\SettingRepositoryInterface;
use DBCore\Setting\DTOs\SettingItem;
use DBCore\Setting\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * 基于数据库的配置存储实现
 *
 * 实现 SettingRepositoryInterface，以 core_settings 数据表
 * 作为配置项的持久化后端，通过 Setting Eloquent 模型进行读写。
 *
 * 缓存策略说明（当前骨架阶段预留，后续实现）：
 * - get() 应优先读取内存缓存，未命中时查询数据库并回写缓存
 * - set() 写入数据库后，需同步刷新对应缓存键
 * - 缓存驱动由 dbcore.setting.cache_driver 配置项决定
 *
 * 加密策略说明（当前骨架阶段预留，后续实现）：
 * - 写入 is_encrypted = true 的字段前，需通过 Laravel Encrypter 加密 value
 * - 读取时若 is_encrypted = true，需自动解密后返回
 *
 * 分组策略：
 * - 所有操作默认以 "group.key" 格式解析键名，group 缺省为 "general"
 *
 * Laravel Cache 集成策略（跨请求缓存）：
 * - all() 方法的结果在 cache_enabled=true 时写入 Laravel Cache
 * - set() / forget() 写库后同步清除 all() 缓存快照
 * - 内存 $cache 数组仍负责请求内二级加速
 */
class DatabaseSettingRepository implements SettingRepositoryInterface
{
    /**
     * 内存级一级缓存，避免同一请求周期内重复查询数据库
     *
     * 键格式："{group}.{key}"
     *
     * @var array<string, mixed>
     */
    protected array $cache = [];

    /**
     * 读取指定键的配置值
     *
     * 优先从内存缓存读取，未命中则查询数据库。
     * 键名格式为 "group.key"，若不含点号则使用默认分组 "general"。
     *
     * @param  string $key     配置键名，建议格式 "group.key"
     * @param  mixed  $default 键不存在时返回的默认值
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        // 命中内存缓存，直接返回，避免重复数据库查询
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        [$group, $realKey] = $this->parseKey($key);

        $record = Setting::query()
            ->where('group', $group)
            ->where('key', $realKey)
            ->first();

        if ($record === null) {
            return $default;
        }

        // 反序列化存储值，并写入内存缓存
        $value = $this->unserializeValue($record->value);
        $this->cache[$key] = $value;

        return $value;
    }

    /**
     * 写入或更新指定键的配置值
     *
     * 以 upsert 语义操作数据库（存在则更新，不存在则插入），
     * 写入完成后刷新内存缓存。
     *
     * @param string      $key   配置键名，建议格式 "group.key"
     * @param mixed       $value 配置值，复杂类型将序列化后存储
     * @param string|null $type  类型提示（当前阶段忽略，预留扩展）
     */
    public function set(string $key, mixed $value, ?string $type = null): void
    {
        [$group, $realKey] = $this->parseKey($key);

        // 序列化值以支持数组、对象等复杂类型的持久化
        $serialized = $this->serializeValue($value);

        Setting::query()->updateOrCreate(
            ['group' => $group, 'key' => $realKey],
            ['value' => $serialized],
        );

        // 更新内存缓存，确保本请求周期内读取一致
        $this->cache[$key] = $value;

        // 清除 all() 的跨请求缓存快照，保证数据一致性
        if ($this->isCacheEnabled()) {
            Cache::forget($this->getCacheKey());
        }
    }

    /**
     * 判断指定键是否存在
     *
     * @param string $key 配置键名，建议格式 "group.key"
     */
    public function has(string $key): bool
    {
        // 内存缓存命中，直接判定存在
        if (array_key_exists($key, $this->cache)) {
            return true;
        }

        [$group, $realKey] = $this->parseKey($key);

        return Setting::query()
            ->where('group', $group)
            ->where('key', $realKey)
            ->exists();
    }

    /**
     * 删除指定键的配置项
     *
     * 同时清除内存缓存中的对应条目。
     *
     * @param string $key 配置键名，建议格式 "group.key"
     */
    public function forget(string $key): void
    {
        [$group, $realKey] = $this->parseKey($key);

        Setting::query()
            ->where('group', $group)
            ->where('key', $realKey)
            ->delete();

        // 清除内存缓存
        unset($this->cache[$key]);

        // 清除 all() 的跨请求缓存快照
        if ($this->isCacheEnabled()) {
            Cache::forget($this->getCacheKey());
        }
    }

    /**
     * 获取指定分组下的所有配置项，以 SettingItem 数组返回
     *
     * 适用于批量读取某模块的全部配置，例如 getGroup('mail') 获取邮件配置。
     *
     * @param  string $group 分组标识
     * @return list<SettingItem>
     */
    public function getGroup(string $group): array
    {
        $records = Setting::query()
            ->where('group', $group)
            ->get();

        return $records->map(function (Setting $record): SettingItem {
            return SettingItem::fromArray([
                'key'          => $record->key,
                'value'        => $this->unserializeValue($record->value),
                'group'        => $record->group,
                'autoload'     => false, // 当前阶段占位，后续扩展 autoload 字段
                'is_encrypted' => $record->is_encrypted,
                'created_at'   => $record->created_at?->toIso8601String(),
                'updated_at'   => $record->updated_at?->toIso8601String(),
            ]);
        })->values()->all();
    }

    /**
     * 返回配置项快照，支持按键名前缀过滤
     *
     * 当 cache_enabled=true 时，全量快照写入 Laravel Cache（TTL 1 小时）。
     * 传入 $prefix 时对快照进行内存过滤，不单独缓存子集。
     *
     * @param  string|null         $prefix 键名前缀（可选），例如 "mail."
     * @return array<string, mixed>
     */
    public function all(?string $prefix = null): array
    {
        if ($this->isCacheEnabled()) {
            $snapshot = Cache::remember(
                $this->getCacheKey(),
                3600,
                fn () => $this->loadAllFromDatabase()
            );
        } else {
            $snapshot = $this->loadAllFromDatabase();
        }

        // 传入前缀时进行内存过滤，不额外缓存子集阻止缓存层复杂化
        if ($prefix === null) {
            return $snapshot;
        }

        return array_filter(
            $snapshot,
            static fn (string $key) => str_starts_with($key, $prefix),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * 清除持久化缓存和内存缓存
     *
     * 同时清除请求内存 $cache 数组和 Laravel Cache 中的全量快照。
     * 适用于测试坛置、部署后强制个刷等场景。
     */
    public function clearCache(): void
    {
        // 清空请求内存缓存
        $this->cache = [];

        // 清除 Laravel Cache 中的全量快照（仅当已启用时执行）
        if ($this->isCacheEnabled()) {
            Cache::forget($this->getCacheKey());
        }
    }

    /**
     * 从数据库加载全部配置项，返回扁平 "group.key" => value 数组
     *
     * 此方法仅供 all() 内部调用，外部不应直接使用。
     *
     * @return array<string, mixed>
     */
    private function loadAllFromDatabase(): array
    {
        $records = Setting::query()->get();
        $result  = [];

        foreach ($records as $record) {
            // 以 "group.key" 格式重组键名，与 get/set 保持一致
            $compositeKey          = $record->group . '.' . $record->key;
            $result[$compositeKey] = $this->unserializeValue($record->value);
        }

        return $result;
    }

    /**
     * 判断是否启用 Laravel Cache 进行跨请求缓存
     */
    private function isCacheEnabled(): bool
    {
        return (bool) config('dbcore.setting.cache_enabled', false);
    }

    /**
     * 返回 all() 缓存在 Laravel Cache 中使用的键名
     */
    private function getCacheKey(): string
    {
        return (string) config('dbcore.setting.cache_key', 'dbcore.settings');
    }

    /**
     * 解析配置键名，拆分为 [group, key] 二元组
     *
     * 规则：若键名包含点号，第一段为 group，其余为 key；
     * 若不含点号，group 默认为 "general"。
     *
     * 示例：
     * - "mail.driver"  → ["mail", "driver"]
     * - "debug"        → ["general", "debug"]
     * - "a.b.c"        → ["a", "b.c"]
     *
     * @param  string  $key
     * @return array{0: string, 1: string}
     */
    protected function parseKey(string $key): array
    {
        $dotPosition = strpos($key, '.');

        if ($dotPosition === false) {
            return ['general', $key];
        }

        // 第一个点之前为 group，之后为 key（key 本身可包含点号）
        return [
            substr($key, 0, $dotPosition),
            substr($key, $dotPosition + 1),
        ];
    }

    /**
     * 将配置值序列化为可持久化的字符串
     *
     * 当前使用 JSON 编码，支持数组、对象、标量等类型。
     * 若 JSON 编码失败，回退为 PHP serialize()。
     *
     * @param mixed $value 原始配置值
     */
    protected function serializeValue(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * 将存储层的字符串反序列化为原始 PHP 值
     *
     * 优先尝试 JSON 解码，若不是合法 JSON 则原样返回字符串。
     *
     * @param  string|null $raw 数据库中存储的原始字符串
     * @return mixed
     */
    protected function unserializeValue(?string $raw): mixed
    {
        if ($raw === null) {
            return null;
        }

        // 尝试 JSON 解码，失败则视为纯字符串直接返回
        $decoded = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $decoded;
        }

        return $raw;
    }
}
