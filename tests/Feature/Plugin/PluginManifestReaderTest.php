<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Plugin;

use DBCore\Plugin\PluginManifestReader;
use DBCore\Tests\TestCase;

/**
 * PluginManifestReader 读取能力测试
 *
 * 覆盖 plugin.json 读取的正常路径、失败路径与边界情况：
 * - 合法 manifest 的字段解析与标准化
 * - 目录不存在、文件缺失、JSON 损坏等失败路径
 * - 必填字段缺失时的拒绝行为
 * - 可选字段的默认值填充
 */
class PluginManifestReaderTest extends TestCase
{
    private PluginManifestReader $reader;
    /** @var list<string> 用例结束时需清理的临时目录 */
    private array $tmpDirs = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->reader = new PluginManifestReader();
    }

    protected function tearDown(): void
    {
        foreach ($this->tmpDirs as $dir) {
            if (is_dir($dir)) {
                array_map('unlink', array_filter(glob($dir . '/*') ?: [], 'is_file'));
                rmdir($dir);
            }
        }
        parent::tearDown();
    }

    // -----------------------------------------------------------------------
    // 正常路径
    // -----------------------------------------------------------------------

    /**
     * 合法的 plugin.json 能被正确解析并返回标准化数组
     */
    public function test_read_returns_normalized_array_for_valid_manifest(): void
    {
        $dir = $this->makePluginDir('demo-plugin', [
            'name'         => 'Demo Plugin',
            'alias'        => 'demo/plugin',
            'version'      => '1.2.3',
            'description'  => '演示插件',
            'providers'    => ['Demo\\DemoServiceProvider'],
            'dependencies' => ['core/auth'],
        ]);

        $errors = [];
        $result = $this->reader->read($dir, $errors);

        $this->assertNotNull($result);
        $this->assertEmpty($errors);
        $this->assertSame('demo/plugin', $result['identifier']);
        $this->assertSame('Demo Plugin', $result['name']);
        $this->assertSame('1.2.3', $result['version']);
        $this->assertSame('演示插件', $result['description']);
        $this->assertSame(['core/auth'], $result['dependencies']);
        $this->assertSame(['Demo\\DemoServiceProvider'], $result['extra']['providers']);
        $this->assertSame($dir, $result['extra']['path']);
    }

    /**
     * providers / dependencies 字段缺失时，标准化后应为空数组
     */
    public function test_read_fills_default_empty_arrays_for_optional_fields(): void
    {
        $dir = $this->makePluginDir('minimal-plugin', [
            'name'    => 'Minimal Plugin',
            'alias'   => 'demo/minimal',
            'version' => '0.1.0',
        ]);

        $result = $this->reader->read($dir);

        $this->assertNotNull($result);
        $this->assertSame([], $result['dependencies']);
        $this->assertSame([], $result['extra']['providers']);
        $this->assertSame('', $result['description']);
    }

    /**
     * providers 中含非字符串元素时，应被过滤丢弃
     */
    public function test_read_filters_non_string_items_from_providers(): void
    {
        $dir = $this->makePluginDir('filter-test', [
            'name'      => 'Filter Test',
            'alias'     => 'demo/filter',
            'version'   => '1.0.0',
            'providers' => ['Valid\\Provider', 123, null, '', 'Another\\Provider'],
        ]);

        $result = $this->reader->read($dir);

        $this->assertNotNull($result);
        $this->assertSame(['Valid\\Provider', 'Another\\Provider'], $result['extra']['providers']);
    }

    /**
     * readAsManifest() 应返回 PluginManifest 实例，identifier 与 alias 一致
     */
    public function test_read_as_manifest_returns_plugin_manifest_instance(): void
    {
        $dir = $this->makePluginDir('manifest-obj', [
            'name'    => 'Manifest Plugin',
            'alias'   => 'demo/manifest',
            'version' => '2.0.0',
        ]);

        $manifest = $this->reader->readAsManifest($dir);

        $this->assertNotNull($manifest);
        $this->assertSame('demo/manifest', $manifest->identifier);
        $this->assertSame('Manifest Plugin', $manifest->name);
        $this->assertSame('2.0.0', $manifest->version);
    }

    // -----------------------------------------------------------------------
    // 失败路径
    // -----------------------------------------------------------------------

    /**
     * 插件目录不存在时返回 null 并收集错误信息
     */
    public function test_read_returns_null_when_directory_not_exist(): void
    {
        $errors = [];
        $result = $this->reader->read('/nonexistent/path/9999', $errors);

        $this->assertNull($result);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('不存在', $errors[0]);
    }

    /**
     * 目录下无 plugin.json 时返回 null 并收集错误信息
     */
    public function test_read_returns_null_when_manifest_file_missing(): void
    {
        $dir = sys_get_temp_dir() . '/dbcore_no_manifest_' . uniqid();
        mkdir($dir);
        $this->tmpDirs[] = $dir;

        $errors = [];
        $result = $this->reader->read($dir, $errors);

        $this->assertNull($result);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('plugin.json', $errors[0]);
    }

    /**
     * plugin.json 内容不是合法 JSON 时返回 null
     */
    public function test_read_returns_null_when_json_is_invalid(): void
    {
        $dir = sys_get_temp_dir() . '/dbcore_bad_json_' . uniqid();
        mkdir($dir);
        $this->tmpDirs[] = $dir;
        file_put_contents($dir . '/plugin.json', '{ this is not json }');

        $errors = [];
        $result = $this->reader->read($dir, $errors);

        $this->assertNull($result);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('JSON', $errors[0]);
    }

    /**
     * plugin.json 内容为空时返回 null
     */
    public function test_read_returns_null_when_file_is_empty(): void
    {
        $dir = sys_get_temp_dir() . '/dbcore_empty_json_' . uniqid();
        mkdir($dir);
        $this->tmpDirs[] = $dir;
        file_put_contents($dir . '/plugin.json', '');

        $errors = [];
        $result = $this->reader->read($dir, $errors);

        $this->assertNull($result);
        $this->assertNotEmpty($errors);
    }

    // -----------------------------------------------------------------------
    // 必填字段校验
    // -----------------------------------------------------------------------

    /**
     * 缺少 name 字段时读取失败，错误信息应提及缺失字段
     */
    public function test_read_fails_when_name_is_missing(): void
    {
        $dir = $this->makePluginDir('missing-name', [
            'alias'   => 'demo/missing-name',
            'version' => '1.0.0',
        ]);

        $errors = [];
        $result = $this->reader->read($dir, $errors);

        $this->assertNull($result);
        $this->assertStringContainsString('name', $errors[0]);
    }

    /**
     * 缺少 alias 字段时读取失败
     */
    public function test_read_fails_when_alias_is_missing(): void
    {
        $dir = $this->makePluginDir('missing-alias', [
            'name'    => 'No Alias Plugin',
            'version' => '1.0.0',
        ]);

        $errors = [];
        $result = $this->reader->read($dir, $errors);

        $this->assertNull($result);
        $this->assertStringContainsString('alias', $errors[0]);
    }

    /**
     * 缺少 version 字段时读取失败
     */
    public function test_read_fails_when_version_is_missing(): void
    {
        $dir = $this->makePluginDir('missing-version', [
            'name'  => 'No Version Plugin',
            'alias' => 'demo/no-version',
        ]);

        $errors = [];
        $result = $this->reader->read($dir, $errors);

        $this->assertNull($result);
        $this->assertStringContainsString('version', $errors[0]);
    }

    // -----------------------------------------------------------------------
    // 辅助方法
    // -----------------------------------------------------------------------

    /**
     * 创建临时插件目录并写入 plugin.json，在 tearDown 中自动清理
     *
     * @param  string               $name 目录名后缀（用于区分不同用例）
     * @param  array<string, mixed> $data plugin.json 内容
     * @return string 临时插件目录绝对路径
     */
    private function makePluginDir(string $name, array $data): string
    {
        $dir = sys_get_temp_dir() . '/dbcore_' . $name . '_' . uniqid();
        mkdir($dir);
        $this->tmpDirs[] = $dir;
        file_put_contents($dir . '/plugin.json', json_encode($data));

        return $dir;
    }
}
