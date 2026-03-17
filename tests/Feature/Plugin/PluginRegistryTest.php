<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Plugin;

use DBCore\Plugin\PluginRegistry;
use DBCore\Tests\TestCase;

/**
 * PluginRegistry 内存集合管理测试
 *
 * 覆盖注册表作为纯内存数据容器的全部公开方法：
 * - set() 批量覆盖写入
 * - add() 单条写入与幂等覆盖
 * - all() 返回完整集合
 * - find() 按 alias 查找
 * - has() 存在性检查
 * - clear() 清空
 * - add() 对无效条目的静默跳过行为
 */
class PluginRegistryTest extends TestCase
{
    private PluginRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registry = new PluginRegistry();
    }

    // -----------------------------------------------------------------------
    // add()
    // -----------------------------------------------------------------------

    /**
     * add() 正常写入一条插件元信息，can 用 has() 和 find() 验证
     */
    public function test_add_stores_plugin_by_identifier(): void
    {
        $this->registry->add($this->makePlugin('demo/auth'));

        $this->assertTrue($this->registry->has('demo/auth'));
        $this->assertCount(1, $this->registry->all());
    }

    /**
     * add() 写入同一 alias 时覆盖旧数据（幂等覆盖）
     */
    public function test_add_overwrites_existing_entry_with_same_alias(): void
    {
        $this->registry->add($this->makePlugin('demo/auth', '1.0.0'));
        $this->registry->add($this->makePlugin('demo/auth', '2.0.0'));

        $this->assertCount(1, $this->registry->all());
        $this->assertSame('2.0.0', $this->registry->find('demo/auth')['version']);
    }

    /**
     * add() 同时兼容 identifier 和 alias 两个键名
     */
    public function test_add_accepts_alias_key_as_fallback(): void
    {
        $this->registry->add([
            'alias'   => 'demo/fallback',
            'name'    => 'Fallback Plugin',
            'version' => '1.0.0',
        ]);

        $this->assertTrue($this->registry->has('demo/fallback'));
    }

    /**
     * add() 在 identifier 和 alias 均缺失时静默跳过，不写入注册表
     */
    public function test_add_silently_skips_entry_without_alias(): void
    {
        $this->registry->add(['name' => 'No Alias Plugin', 'version' => '1.0.0']);

        $this->assertCount(0, $this->registry->all());
    }

    /**
     * add() 在 alias 为纯空白字符串时静默跳过
     */
    public function test_add_silently_skips_entry_with_blank_alias(): void
    {
        $this->registry->add(['identifier' => '   ', 'name' => 'Blank Alias']);

        $this->assertCount(0, $this->registry->all());
    }

    // -----------------------------------------------------------------------
    // set()
    // -----------------------------------------------------------------------

    /**
     * set() 批量写入后，注册表只保留本次批量数据
     */
    public function test_set_replaces_all_existing_entries(): void
    {
        // 先写入一条旧数据
        $this->registry->add($this->makePlugin('old/plugin'));

        $this->registry->set([
            $this->makePlugin('new/alpha'),
            $this->makePlugin('new/beta'),
        ]);

        $this->assertCount(2, $this->registry->all());
        $this->assertFalse($this->registry->has('old/plugin'));
        $this->assertTrue($this->registry->has('new/alpha'));
        $this->assertTrue($this->registry->has('new/beta'));
    }

    /**
     * set() 批量中含无效条目时，跳过无效条目但其余条目正常写入
     */
    public function test_set_skips_invalid_entries_in_batch(): void
    {
        $this->registry->set([
            $this->makePlugin('valid/plugin'),
            ['name' => 'No Alias'],
            ['identifier' => '', 'name' => 'Empty Alias'],
        ]);

        $this->assertCount(1, $this->registry->all());
        $this->assertTrue($this->registry->has('valid/plugin'));
    }

    // -----------------------------------------------------------------------
    // find()
    // -----------------------------------------------------------------------

    /**
     * find() 返回存在的插件元信息数组
     */
    public function test_find_returns_plugin_data_when_exists(): void
    {
        $this->registry->add($this->makePlugin('demo/setting', '3.0.0'));

        $result = $this->registry->find('demo/setting');

        $this->assertNotNull($result);
        $this->assertSame('demo/setting', $result['identifier']);
        $this->assertSame('3.0.0', $result['version']);
    }

    /**
     * find() 在 alias 不存在时返回 null
     */
    public function test_find_returns_null_when_not_exists(): void
    {
        $this->assertNull($this->registry->find('not/exists'));
    }

    // -----------------------------------------------------------------------
    // has()
    // -----------------------------------------------------------------------

    /**
     * has() 对已注册 alias 返回 true，未注册 alias 返回 false
     */
    public function test_has_returns_correct_boolean(): void
    {
        $this->registry->add($this->makePlugin('demo/plugin'));

        $this->assertTrue($this->registry->has('demo/plugin'));
        $this->assertFalse($this->registry->has('demo/other'));
    }

    // -----------------------------------------------------------------------
    // clear()
    // -----------------------------------------------------------------------

    /**
     * clear() 清空后注册表为空，count() 返回 0
     */
    public function test_clear_empties_the_registry(): void
    {
        $this->registry->add($this->makePlugin('demo/a'));
        $this->registry->add($this->makePlugin('demo/b'));

        $this->registry->clear();

        $this->assertCount(0, $this->registry->all());
        $this->assertSame(0, $this->registry->count());
    }

    // -----------------------------------------------------------------------
    // count() / all()
    // -----------------------------------------------------------------------

    /**
     * count() 正确反映注册表中的插件数量
     */
    public function test_count_reflects_registered_plugin_count(): void
    {
        $this->assertSame(0, $this->registry->count());

        $this->registry->add($this->makePlugin('demo/a'));
        $this->assertSame(1, $this->registry->count());

        $this->registry->add($this->makePlugin('demo/b'));
        $this->assertSame(2, $this->registry->count());
    }

    /**
     * all() 返回以 alias 为键的关联数组
     */
    public function test_all_returns_associative_array_keyed_by_alias(): void
    {
        $this->registry->add($this->makePlugin('demo/x'));
        $this->registry->add($this->makePlugin('demo/y'));

        $all = $this->registry->all();

        $this->assertArrayHasKey('demo/x', $all);
        $this->assertArrayHasKey('demo/y', $all);
    }

    // -----------------------------------------------------------------------
    // 辅助方法
    // -----------------------------------------------------------------------

    /**
     * 构造一个合法的最小插件元信息数组
     *
     * @param  string $alias   插件别名
     * @param  string $version 版本号
     * @return array<string, mixed>
     */
    private function makePlugin(string $alias, string $version = '1.0.0'): array
    {
        return [
            'identifier'   => $alias,
            'name'         => 'Plugin ' . $alias,
            'version'      => $version,
            'description'  => '',
            'dependencies' => [],
            'extra'        => ['providers' => [], 'path' => '/tmp/' . $alias],
        ];
    }
}
