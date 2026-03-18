<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Setting;

use DBCore\Setting\Models\Setting;
use DBCore\Setting\Repositories\DatabaseSettingRepository;
use DBCore\Tests\TestCase;

/**
 * DatabaseSettingRepository 集成测试
 *
 * 直接测试 Repository 层的数据库持久化能力，验证：
 * - CRUD 操作是否真实写入 core_settings 表
 * - type 自动推断与反序列化是否正确
 * - has / forget / all 的数据库行为
 *
 * 测试环境：SQLite :memory:，每个用例前重建迁移。
 */
class DatabaseSettingRepositoryTest extends TestCase
{
    private DatabaseSettingRepository $repo;

    /**
     * 每个测试方法前建表并实例化 Repository
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->runPackageMigrations();
        $this->repo = $this->app->make(DatabaseSettingRepository::class);
    }

    // -----------------------------------------------------------------------
    // set / get — 数据库实际落地验证
    // -----------------------------------------------------------------------

    /**
     * set() 写入字符串后，数据库中应存在对应记录
     */
    public function test_set_creates_database_record(): void
    {
        $this->repo->set('site.name', 'DBCore');

        // 直接查询 Eloquent 模型，确认记录已写入数据库
        $record = Setting::query()->where('key', 'site.name')->first();

        $this->assertNotNull($record);
        $this->assertSame('DBCore', $record->value);
        $this->assertSame('string', $record->type);
    }

    /**
     * set() 整型值时，type 字段应被自动推断为 'int'
     */
    public function test_set_int_infers_type_correctly(): void
    {
        $this->repo->set('app.timeout', 30);

        $record = Setting::query()->where('key', 'app.timeout')->first();

        $this->assertNotNull($record);
        $this->assertSame('30', $record->value);   // 数据库中以字符串存储
        $this->assertSame('int', $record->type);
    }

    /**
     * set() 布尔值时，type 应为 'bool'，value 应为 '1' 或 '0'
     */
    public function test_set_bool_infers_type_and_serializes_correctly(): void
    {
        $this->repo->set('app.debug', true);
        $this->repo->set('app.maintenance', false);

        $debugRecord = Setting::query()->where('key', 'app.debug')->first();
        $maintRecord = Setting::query()->where('key', 'app.maintenance')->first();

        $this->assertSame('bool', $debugRecord->type);
        $this->assertSame('1', $debugRecord->value);
        $this->assertSame('bool', $maintRecord->type);
        $this->assertSame('0', $maintRecord->value);
    }

    /**
     * set() 数组类型时，type 应为 'json'，value 应为合法 JSON 字符串
     */
    public function test_set_array_infers_type_as_json(): void
    {
        $this->repo->set('app.admins', ['alice', 'bob']);

        $record = Setting::query()->where('key', 'app.admins')->first();

        $this->assertSame('json', $record->type);
        $this->assertJson($record->value);
        $this->assertSame(['alice', 'bob'], json_decode($record->value, true));
    }

    /**
     * set() 传入显式 type 时，应以传入值为准，不自动推断
     */
    public function test_set_uses_explicit_type_over_inferred(): void
    {
        // 值为字符串 "1"，但显式标记为 'bool'
        $this->repo->set('feature.flag', '1', 'bool');

        $record = Setting::query()->where('key', 'feature.flag')->first();

        $this->assertSame('bool', $record->type);
    }

    /**
     * set() 重复调用相同 key 时，应更新而非新增（updateOrCreate 语义）
     */
    public function test_set_updates_existing_record(): void
    {
        $this->repo->set('mail.driver', 'smtp');
        $this->repo->set('mail.driver', 'mailgun');

        // 数据库中只应存在一条记录
        $count = Setting::query()->where('key', 'mail.driver')->count();
        $this->assertSame(1, $count);

        $record = Setting::query()->where('key', 'mail.driver')->first();
        $this->assertSame('mailgun', $record->value);
    }

    // -----------------------------------------------------------------------
    // get — 反序列化还原
    // -----------------------------------------------------------------------

    /**
     * get() 对 int 类型应还原为 PHP int
     */
    public function test_get_deserializes_int(): void
    {
        $this->repo->set('app.timeout', 30);

        $this->assertSame(30, $this->repo->get('app.timeout'));
    }

    /**
     * get() 对 bool 类型应还原为 PHP bool
     */
    public function test_get_deserializes_bool(): void
    {
        $this->repo->set('app.debug', true);
        $this->repo->set('app.maintenance', false);

        $this->assertTrue($this->repo->get('app.debug'));
        $this->assertFalse($this->repo->get('app.maintenance'));
    }

    /**
     * get() 对 json 类型应还原为 PHP array
     */
    public function test_get_deserializes_json_to_array(): void
    {
        $this->repo->set('app.admins', ['alice', 'bob']);

        $result = $this->repo->get('app.admins');

        $this->assertIsArray($result);
        $this->assertSame(['alice', 'bob'], $result);
    }

    /**
     * get() 键不存在时返回 null
     */
    public function test_get_returns_null_for_missing_key(): void
    {
        $this->assertNull($this->repo->get('nonexistent.key'));
    }

    /**
     * get() 键不存在时返回指定默认值
     */
    public function test_get_returns_default_for_missing_key(): void
    {
        $this->assertSame('fallback', $this->repo->get('nonexistent.key', 'fallback'));
    }

    // -----------------------------------------------------------------------
    // has
    // -----------------------------------------------------------------------

    /**
     * has() 写入后返回 true
     */
    public function test_has_returns_true_after_set(): void
    {
        $this->repo->set('site.locale', 'zh_CN');

        $this->assertTrue($this->repo->has('site.locale'));
    }

    /**
     * has() 未写入时返回 false
     */
    public function test_has_returns_false_for_missing_key(): void
    {
        $this->assertFalse($this->repo->has('nonexistent.key'));
    }

    // -----------------------------------------------------------------------
    // forget
    // -----------------------------------------------------------------------

    /**
     * forget() 后数据库记录应被删除
     */
    public function test_forget_removes_database_record(): void
    {
        $this->repo->set('temp.key', 'value');
        $this->repo->forget('temp.key');

        $this->assertDatabaseMissing('core_settings', ['key' => 'temp.key']);
    }

    /**
     * forget() 对不存在的键不抛出异常
     */
    public function test_forget_nonexistent_key_is_silent(): void
    {
        // 不应抛出任何异常
        $this->repo->forget('ghost.key');

        $this->assertFalse($this->repo->has('ghost.key'));
    }

    // -----------------------------------------------------------------------
    // all
    // -----------------------------------------------------------------------

    /**
     * all() 无数据时返回空数组
     */
    public function test_all_returns_empty_when_no_records(): void
    {
        $this->assertSame([], $this->repo->all());
    }

    /**
     * all() 返回所有配置项，键值均正确
     */
    public function test_all_returns_all_records(): void
    {
        $this->repo->set('mail.driver', 'smtp');
        $this->repo->set('site.name', 'DBCore');

        $all = $this->repo->all();

        $this->assertCount(2, $all);
        $this->assertArrayHasKey('mail.driver', $all);
        $this->assertArrayHasKey('site.name', $all);
        $this->assertSame('smtp', $all['mail.driver']);
        $this->assertSame('DBCore', $all['site.name']);
    }

    /**
     * all($prefix) 只返回匹配前缀的条目，其余条目不包含在内
     */
    public function test_all_with_prefix_filters_by_database_like(): void
    {
        $this->repo->set('mail.driver', 'smtp');
        $this->repo->set('mail.host', 'smtp.example.com');
        $this->repo->set('site.name', 'DBCore');

        $result = $this->repo->all('mail.');

        $this->assertCount(2, $result);
        $this->assertArrayHasKey('mail.driver', $result);
        $this->assertArrayHasKey('mail.host', $result);
        $this->assertArrayNotHasKey('site.name', $result);
    }

    /**
     * all() 返回的数据已按 type 完成反序列化
     */
    public function test_all_deserializes_values_by_type(): void
    {
        $this->repo->set('app.timeout', 30);         // int
        $this->repo->set('app.debug', true);          // bool
        $this->repo->set('app.name', 'DBCore');       // string

        $all = $this->repo->all('app.');

        $this->assertSame(30, $all['app.timeout']);
        $this->assertTrue($all['app.debug']);
        $this->assertSame('DBCore', $all['app.name']);
    }

    // -----------------------------------------------------------------------
    // clearCache
    // -----------------------------------------------------------------------

    /**
     * clearCache() 执行后不影响数据库数据
     */
    public function test_clear_cache_does_not_affect_persisted_data(): void
    {
        $this->repo->set('site.name', 'DBCore');

        $this->repo->clearCache();

        // 数据仍在数据库中
        $this->assertTrue($this->repo->has('site.name'));
        $this->assertSame('DBCore', $this->repo->get('site.name'));
    }

    // -----------------------------------------------------------------------
    // 内存缓存行为
    // -----------------------------------------------------------------------

    /**
     * cache_enabled = true 时，get() 命中缓存后不再读库
     *
     * 绕过 Repository 直接改库后，get() 仍返回缓存值。
     */
    public function test_get_caches_value_in_memory(): void
    {
        $this->app['config']->set('dbcore.setting.cache_enabled', true);

        $this->repo->set('site.name', 'DBCore');
        $this->repo->get('site.name'); // 填充内存缓存

        // 绕过 Repository 直接修改数据库
        Setting::query()->where('key', 'site.name')->update(['value' => 'Modified']);

        // 应返回内存缓存值，不是数据库最新值
        $this->assertSame('DBCore', $this->repo->get('site.name'));
    }

    /**
     * set() 后内存缓存应失效，下次 get() 读库返回最新值
     */
    public function test_set_invalidates_memory_cache(): void
    {
        $this->app['config']->set('dbcore.setting.cache_enabled', true);

        $this->repo->set('site.name', 'DBCore');
        $this->repo->get('site.name'); // 填充内存缓存

        $this->repo->set('site.name', 'Updated'); // 写入后清除缓存

        $this->assertSame('Updated', $this->repo->get('site.name'));
    }

    /**
     * forget() 后内存缓存应失效，下次 get() 返回 null
     */
    public function test_forget_invalidates_memory_cache(): void
    {
        $this->app['config']->set('dbcore.setting.cache_enabled', true);

        $this->repo->set('site.name', 'DBCore');
        $this->repo->get('site.name'); // 填充内存缓存

        $this->repo->forget('site.name'); // 删除后清除缓存

        $this->assertNull($this->repo->get('site.name'));
    }

    /**
     * clearCache() 后应重新读库，能获取到库中最新值
     */
    public function test_clear_cache_allows_fresh_db_read(): void
    {
        $this->app['config']->set('dbcore.setting.cache_enabled', true);

        $this->repo->set('site.name', 'DBCore');
        $this->repo->get('site.name'); // 填充内存缓存

        // 绕过 Repository 直接修改数据库
        Setting::query()->where('key', 'site.name')->update(['value' => 'Modified']);

        $this->repo->clearCache(); // 清空内存缓存

        // 重新读库，应返回最新值
        $this->assertSame('Modified', $this->repo->get('site.name'));
    }

    /**
     * cache_enabled = false 时，每次 get() 均直接读库
     */
    public function test_cache_disabled_always_reads_from_db(): void
    {
        $this->app['config']->set('dbcore.setting.cache_enabled', false);

        $this->repo->set('site.name', 'DBCore');
        $this->repo->get('site.name'); // 缓存未启用，不填充

        // 绕过 Repository 直接修改数据库
        Setting::query()->where('key', 'site.name')->update(['value' => 'Modified']);

        // 缓存未启用，应返回数据库最新值
        $this->assertSame('Modified', $this->repo->get('site.name'));
    }
}
