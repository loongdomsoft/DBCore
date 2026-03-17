<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Setting;

use DBCore\Contracts\SettingRepositoryInterface;
use DBCore\Setting\Exceptions\SettingNotFoundException;
use DBCore\Setting\SettingManager;
use DBCore\Tests\TestCase;

/**
 * SettingManager 集成测试
 *
 * 覆盖 Setting 模块的最小可运行能力：
 * - get / set / has / forget / all
 * - getOrFail 异常路径
 * - setMany 批量写入
 * - getGroup 按前缀过滤
 * - 缓存开关联动（array 驱动，每用例独立）
 *
 * 测试环境：SQLite :memory:，array 缓存驱动。
 * 每个测试方法执行前通过 setUp() 重建数据库表。
 */
class SettingManagerTest extends TestCase
{
    /**
     * 每个测试方法执行前建表并刷新 Repository 内存缓存
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->runPackageMigrations();
    }

    // -----------------------------------------------------------------------
    // get / set / has
    // -----------------------------------------------------------------------

    /**
     * get() 键不存在时返回 null
     */
    public function test_get_returns_null_when_key_missing(): void
    {
        $manager = $this->app->make(SettingManager::class);

        $this->assertNull($manager->get('general.missing'));
    }

    /**
     * get() 键不存在时返回指定默认值
     */
    public function test_get_returns_default_when_key_missing(): void
    {
        $manager = $this->app->make(SettingManager::class);

        $this->assertSame('fallback', $manager->get('general.missing', 'fallback'));
    }

    /**
     * set() 写入后 get() 可以读取到正确值
     */
    public function test_set_and_get_string_value(): void
    {
        $manager = $this->app->make(SettingManager::class);

        $manager->set('mail.driver', 'smtp');

        $this->assertSame('smtp', $manager->get('mail.driver'));
    }

    /**
     * set() 支持写入数组类型的配置值
     */
    public function test_set_and_get_array_value(): void
    {
        $manager = $this->app->make(SettingManager::class);

        $manager->set('app.admins', ['alice', 'bob']);

        $this->assertSame(['alice', 'bob'], $manager->get('app.admins'));
    }

    /**
     * set() 重复写入相同键，值应被更新
     */
    public function test_set_overwrites_existing_key(): void
    {
        $manager = $this->app->make(SettingManager::class);

        $manager->set('mail.driver', 'smtp');
        $manager->set('mail.driver', 'mailgun');

        $this->assertSame('mailgun', $manager->get('mail.driver'));
    }

    /**
     * has() 键存在时返回 true
     */
    public function test_has_returns_true_when_key_exists(): void
    {
        $manager = $this->app->make(SettingManager::class);
        $manager->set('site.name', 'DBCore');

        $this->assertTrue($manager->has('site.name'));
    }

    /**
     * has() 键不存在时返回 false
     */
    public function test_has_returns_false_when_key_missing(): void
    {
        $manager = $this->app->make(SettingManager::class);

        $this->assertFalse($manager->has('site.nonexistent'));
    }

    // -----------------------------------------------------------------------
    // forget
    // -----------------------------------------------------------------------

    /**
     * forget() 删除后 has() 返回 false，get() 返回 null
     */
    public function test_forget_removes_key(): void
    {
        $manager = $this->app->make(SettingManager::class);
        $manager->set('site.name', 'DBCore');

        $manager->forget('site.name');

        $this->assertFalse($manager->has('site.name'));
        $this->assertNull($manager->get('site.name'));
    }

    /**
     * forget() 对不存在的键静默执行，不抛出异常
     */
    public function test_forget_nonexistent_key_does_not_throw(): void
    {
        $manager = $this->app->make(SettingManager::class);

        // 不应抛出任何异常
        $manager->forget('ghost.key');

        $this->assertFalse($manager->has('ghost.key'));
    }

    // -----------------------------------------------------------------------
    // all
    // -----------------------------------------------------------------------

    /**
     * all() 无数据时返回空数组
     */
    public function test_all_returns_empty_array_when_no_settings(): void
    {
        $manager = $this->app->make(SettingManager::class);

        $this->assertSame([], $manager->all());
    }

    /**
     * all() 返回全部已写入的配置项，格式为 "group.key" => value
     */
    public function test_all_returns_all_settings(): void
    {
        $manager = $this->app->make(SettingManager::class);
        $manager->set('mail.driver', 'smtp');
        $manager->set('site.name', 'DBCore');

        $all = $manager->all();

        $this->assertArrayHasKey('mail.driver', $all);
        $this->assertArrayHasKey('site.name', $all);
        $this->assertSame('smtp', $all['mail.driver']);
        $this->assertSame('DBCore', $all['site.name']);
    }

    /**
     * forget() 后 all() 不应再包含被删除的键
     */
    public function test_all_excludes_forgotten_key(): void
    {
        $manager = $this->app->make(SettingManager::class);
        $manager->set('mail.driver', 'smtp');
        $manager->set('site.name', 'DBCore');

        $manager->forget('mail.driver');

        $all = $manager->all();

        $this->assertArrayNotHasKey('mail.driver', $all);
        $this->assertArrayHasKey('site.name', $all);
    }

    /**
     * all() 传入前缀时只返回匹配条目
     */
    public function test_all_with_prefix_filters_correctly(): void
    {
        $manager = $this->app->make(SettingManager::class);
        $manager->set('mail.driver', 'smtp');
        $manager->set('mail.host', 'smtp.example.com');
        $manager->set('site.name', 'DBCore');

        $result = $manager->all('mail.');

        $this->assertArrayHasKey('mail.driver', $result);
        $this->assertArrayHasKey('mail.host', $result);
        $this->assertArrayNotHasKey('site.name', $result);
        $this->assertCount(2, $result);
    }

    /**
     * set() 传入 $type 参数时不应抛出异常
     */
    public function test_set_with_type_hint_does_not_throw(): void
    {
        $manager = $this->app->make(SettingManager::class);

        // $type 当前阶段为扩展点，应被接收但不影响存储行为
        $manager->set('app.debug', true, 'bool');

        $this->assertTrue($manager->get('app.debug'));
    }

    // -----------------------------------------------------------------------
    // clearCache
    // -----------------------------------------------------------------------

    /**
     * clearCache() 执行后，get() 仍能从数据库重新读取到正确值
     */
    public function test_clear_cache_does_not_lose_data(): void
    {
        $manager = $this->app->make(SettingManager::class);
        $manager->set('site.name', 'DBCore');

        // 清除全部缓存状态
        $manager->clearCache();

        // 数据应依然存在，clearCache 只清缓存不删数据
        $this->assertSame('DBCore', $manager->get('site.name'));
    }

    /**
     * clearCache() 后 has() 仍返回正确结果
     */
    public function test_clear_cache_does_not_affect_has(): void
    {
        $manager = $this->app->make(SettingManager::class);
        $manager->set('site.locale', 'zh_CN');

        $manager->clearCache();

        $this->assertTrue($manager->has('site.locale'));
        $this->assertFalse($manager->has('site.nonexistent'));
    }

    // -----------------------------------------------------------------------
    // setMany / getGroup
    // -----------------------------------------------------------------------

    /**
     * setMany() 批量写入关联数组中的全部键值对
     */
    public function test_set_many_writes_multiple_keys(): void
    {
        $manager = $this->app->make(SettingManager::class);

        $manager->setMany([
            'mail.driver' => 'smtp',
            'mail.host'   => 'smtp.example.com',
            'mail.port'   => 587,
        ]);

        $this->assertSame('smtp', $manager->get('mail.driver'));
        $this->assertSame('smtp.example.com', $manager->get('mail.host'));
        $this->assertSame(587, $manager->get('mail.port'));
    }

    /**
     * getGroup() 只返回指定前缀的配置项
     */
    public function test_get_group_returns_only_matching_keys(): void
    {
        $manager = $this->app->make(SettingManager::class);
        $manager->set('mail.driver', 'smtp');
        $manager->set('mail.host', 'smtp.example.com');
        $manager->set('site.name', 'DBCore');

        $mailGroup = $manager->getGroup('mail');

        $this->assertArrayHasKey('mail.driver', $mailGroup);
        $this->assertArrayHasKey('mail.host', $mailGroup);
        $this->assertArrayNotHasKey('site.name', $mailGroup);
        $this->assertCount(2, $mailGroup);
    }

    // -----------------------------------------------------------------------
    // getOrFail
    // -----------------------------------------------------------------------

    /**
     * getOrFail() 键存在时返回正确值
     */
    public function test_get_or_fail_returns_value_when_key_exists(): void
    {
        $manager = $this->app->make(SettingManager::class);
        $manager->set('app.key', 'secret');

        $this->assertSame('secret', $manager->getOrFail('app.key'));
    }

    /**
     * getOrFail() 键不存在时抛出 SettingNotFoundException
     */
    public function test_get_or_fail_throws_when_key_missing(): void
    {
        $manager = $this->app->make(SettingManager::class);

        $this->expectException(SettingNotFoundException::class);

        $manager->getOrFail('missing.key');
    }

    // -----------------------------------------------------------------------
    // Contract 绑定
    // -----------------------------------------------------------------------

    /**
     * IoC 容器应能正确解析 SettingRepositoryInterface
     */
    public function test_repository_contract_resolves_from_container(): void
    {
        $repo = $this->app->make(SettingRepositoryInterface::class);

        $this->assertInstanceOf(SettingRepositoryInterface::class, $repo);
    }
}
