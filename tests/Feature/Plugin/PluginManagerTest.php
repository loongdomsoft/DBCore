<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Plugin;

use DBCore\Plugin\PluginManifestReader;
use DBCore\Plugin\PluginManager;
use DBCore\Plugin\PluginRegistry;
use DBCore\Tests\TestCase;
use InvalidArgumentException;

/**
 * PluginManager 集成测试
 *
 * 覆盖 Plugin MVP 的最小可运行能力，从目录扫描到状态管理的完整链路：
 *
 * - scan()：扫描临时目录，将合法插件写入注册表，损坏插件被跳过
 * - all() / find()：查询代理正确转发至 PluginRegistry
 * - enable() / disable() / isEnabled()：内存状态管理
 * - bootEnabled()：宿主注入持久化状态
 * - scanErrors()：损坏插件产生可读错误信息
 *
 * 测试不依赖数据库，所有状态在内存中完成。
 */
class PluginManagerTest extends TestCase
{
    private PluginManager $manager;
    /** @var list<string> tearDown 需清理的临时目录 */
    private array $tmpDirs = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = new PluginManager(
            new PluginManifestReader(),
            new PluginRegistry(),
        );
    }

    protected function tearDown(): void
    {
        // 按倒序清理（先清理子目录，再清理父目录）
        foreach (array_reverse($this->tmpDirs) as $dir) {
            $this->deleteDirectory($dir);
        }
        parent::tearDown();
    }

    /**
     * 递归删除目录及其所有内容
     */
    private function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }

        rmdir($dir);
    }

    // -----------------------------------------------------------------------
    // scan()
    // -----------------------------------------------------------------------

    /**
     * scan() 扫描目录后，合法插件出现在 all() 返回的集合中
     */
    public function test_scan_discovers_valid_plugins(): void
    {
        $base = $this->makeScanBase([
            'demo/auth'    => ['name' => 'Demo Auth',    'version' => '1.0.0'],
            'demo/setting' => ['name' => 'Demo Setting', 'version' => '2.0.0'],
        ]);

        // 覆盖 scan_paths 配置，指向临时目录
        config(['dbcore.plugin.scan_paths' => [$base]]);

        $discovered = $this->manager->scan();

        $this->assertCount(2, $discovered);
        $this->assertCount(2, $this->manager->all());
        $this->assertTrue($this->manager->find('demo/auth') !== null);
        $this->assertTrue($this->manager->find('demo/setting') !== null);
    }

    /**
     * scan() 对损坏插件（缺少 alias）静默跳过，不影响其他插件的注册
     */
    public function test_scan_skips_broken_plugin_and_continues(): void
    {
        $base = $this->makeScanBase([
            'demo/good' => ['name' => 'Good Plugin', 'version' => '1.0.0'],
        ]);

        // 创建一个缺少 alias 的损坏插件目录
        $badDir = $base . DIRECTORY_SEPARATOR . 'bad-plugin';
        mkdir($badDir);
        file_put_contents($badDir . '/plugin.json', json_encode(['name' => 'Bad']));

        config(['dbcore.plugin.scan_paths' => [$base]]);
        $discovered = $this->manager->scan();

        $this->assertCount(1, $discovered, '只有合法插件应被发现');
        $this->assertNotEmpty($this->manager->scanErrors(), '损坏插件应产生 scanErrors');
    }

    /**
     * scan_paths 中配置了不存在的目录时，不抛异常，返回空集合
     */
    public function test_scan_tolerates_nonexistent_scan_path(): void
    {
        config(['dbcore.plugin.scan_paths' => ['/nonexistent/plugins/path']]);

        $discovered = $this->manager->scan();

        $this->assertSame([], $discovered);
    }

    /**
     * scan() 使用绝对路径时直接使用，不拼接 base_path()
     */
    public function test_scan_treats_absolute_path_directly(): void
    {
        $base = $this->makeScanBase([
            'demo/abs' => ['name' => 'AbsPath Plugin', 'version' => '1.0.0'],
        ]);

        config(['dbcore.plugin.scan_paths' => [$base]]);
        $discovered = $this->manager->scan();

        $this->assertCount(1, $discovered);
    }

    // -----------------------------------------------------------------------
    // all() / find()
    // -----------------------------------------------------------------------

    /**
     * find() 返回匹配 alias 的元信息数组
     */
    public function test_find_returns_plugin_data_by_alias(): void
    {
        $this->seedRegistry(['demo/plugin' => ['name' => 'Demo Plugin', 'version' => '1.0.0']]);

        $result = $this->manager->find('demo/plugin');

        $this->assertNotNull($result);
        $this->assertSame('Demo Plugin', $result['name']);
    }

    /**
     * find() 在 alias 未注册时返回 null
     */
    public function test_find_returns_null_for_unregistered_alias(): void
    {
        $this->assertNull($this->manager->find('no/such'));
    }

    /**
     * all() 返回所有已注册插件的完整集合
     */
    public function test_all_returns_all_registered_plugins(): void
    {
        $this->seedRegistry([
            'demo/a' => ['name' => 'Plugin A', 'version' => '1.0.0'],
            'demo/b' => ['name' => 'Plugin B', 'version' => '1.0.0'],
        ]);

        $all = $this->manager->all();

        $this->assertCount(2, $all);
        $this->assertArrayHasKey('demo/a', $all);
        $this->assertArrayHasKey('demo/b', $all);
    }

    // -----------------------------------------------------------------------
    // enable() / disable() / isEnabled()
    // -----------------------------------------------------------------------

    /**
     * enable() 后 isEnabled() 返回 true
     */
    public function test_enable_marks_plugin_as_enabled(): void
    {
        $this->seedRegistry(['demo/plugin' => ['name' => 'Demo', 'version' => '1.0.0']]);

        $this->manager->enable('demo/plugin');

        $this->assertTrue($this->manager->isEnabled('demo/plugin'));
    }

    /**
     * disable() 后 isEnabled() 返回 false
     */
    public function test_disable_marks_plugin_as_disabled(): void
    {
        $this->seedRegistry(['demo/plugin' => ['name' => 'Demo', 'version' => '1.0.0']]);

        $this->manager->enable('demo/plugin');
        $this->manager->disable('demo/plugin');

        $this->assertFalse($this->manager->isEnabled('demo/plugin'));
    }

    /**
     * 未调用 enable() 时，isEnabled() 默认返回 false
     */
    public function test_is_enabled_returns_false_by_default(): void
    {
        $this->seedRegistry(['demo/plugin' => ['name' => 'Demo', 'version' => '1.0.0']]);

        $this->assertFalse($this->manager->isEnabled('demo/plugin'));
    }

    /**
     * enable() 对未注册插件应抛出 InvalidArgumentException
     */
    public function test_enable_throws_for_unregistered_plugin(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/no\/such/');

        $this->manager->enable('no/such');
    }

    /**
     * disable() 对未注册插件应抛出 InvalidArgumentException
     */
    public function test_disable_throws_for_unregistered_plugin(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->manager->disable('no/such');
    }

    // -----------------------------------------------------------------------
    // bootEnabled()
    // -----------------------------------------------------------------------

    /**
     * bootEnabled() 注入列表后，对应插件的 isEnabled() 返回 true
     */
    public function test_boot_enabled_initializes_enabled_set_from_list(): void
    {
        $this->seedRegistry([
            'demo/a' => ['name' => 'A', 'version' => '1.0.0'],
            'demo/b' => ['name' => 'B', 'version' => '1.0.0'],
            'demo/c' => ['name' => 'C', 'version' => '1.0.0'],
        ]);

        $this->manager->bootEnabled(['demo/a', 'demo/c']);

        $this->assertTrue($this->manager->isEnabled('demo/a'));
        $this->assertFalse($this->manager->isEnabled('demo/b'));
        $this->assertTrue($this->manager->isEnabled('demo/c'));
    }

    /**
     * bootEnabled() 完全覆盖之前通过 enable() 设置的状态
     */
    public function test_boot_enabled_overwrites_previous_state(): void
    {
        $this->seedRegistry([
            'demo/a' => ['name' => 'A', 'version' => '1.0.0'],
            'demo/b' => ['name' => 'B', 'version' => '1.0.0'],
        ]);

        $this->manager->enable('demo/a');
        // bootEnabled 应清空之前的状态，只保留新列表
        $this->manager->bootEnabled(['demo/b']);

        $this->assertFalse($this->manager->isEnabled('demo/a'));
        $this->assertTrue($this->manager->isEnabled('demo/b'));
    }

    /**
     * bootEnabled() 传入列表中的空白字符串条目应被忽略
     */
    public function test_boot_enabled_ignores_blank_aliases(): void
    {
        $this->manager->bootEnabled(['', '  ']);

        $this->assertSame([], $this->manager->enabledAliases());
    }

    /**
     * enabledAliases() 返回当前所有已启用的 alias 列表
     */
    public function test_enabled_aliases_returns_list_of_enabled_plugins(): void
    {
        $this->seedRegistry([
            'demo/x' => ['name' => 'X', 'version' => '1.0.0'],
            'demo/y' => ['name' => 'Y', 'version' => '1.0.0'],
        ]);

        $this->manager->enable('demo/x');
        $this->manager->enable('demo/y');

        $aliases = $this->manager->enabledAliases();
        sort($aliases);

        $this->assertSame(['demo/x', 'demo/y'], $aliases);
    }

    // -----------------------------------------------------------------------
    // scanErrors()
    // -----------------------------------------------------------------------

    /**
     * 扫描无损坏插件时，scanErrors() 返回空数组
     */
    public function test_scan_errors_is_empty_when_all_plugins_are_valid(): void
    {
        $base = $this->makeScanBase([
            'demo/clean' => ['name' => 'Clean Plugin', 'version' => '1.0.0'],
        ]);

        config(['dbcore.plugin.scan_paths' => [$base]]);
        $this->manager->scan();

        $this->assertEmpty($this->manager->scanErrors());
    }

    // -----------------------------------------------------------------------
    // 辅助方法
    // -----------------------------------------------------------------------

    /**
     * 创建包含多个插件子目录的临时扫描根目录
     *
     * @param  array<string, array<string, mixed>> $plugins  alias => 附加字段
     * @return string 扫描根目录绝对路径
     */
    private function makeScanBase(array $plugins): string
    {
        $base = sys_get_temp_dir() . '/dbcore_scan_' . uniqid();
        mkdir($base);
        $this->tmpDirs[] = $base;

        foreach ($plugins as $alias => $extra) {
            $slugDir = $base . DIRECTORY_SEPARATOR . str_replace('/', '-', $alias);
            mkdir($slugDir);
            $this->tmpDirs[] = $slugDir;

            $payload = array_merge(['alias' => $alias], $extra);
            file_put_contents($slugDir . '/plugin.json', json_encode($payload));
        }

        return $base;
    }

    /**
     * 直接向 PluginRegistry 写入数据，绕过文件系统，用于 enable/disable 相关测试
     *
     * @param array<string, array<string, mixed>> $plugins alias => 附加字段
     */
    private function seedRegistry(array $plugins): void
    {
        $registry = $this->manager->registry();

        foreach ($plugins as $alias => $extra) {
            $registry->add(array_merge([
                'identifier'   => $alias,
                'dependencies' => [],
                'extra'        => ['providers' => [], 'path' => '/tmp/' . $alias],
            ], $extra));
        }
    }
}
