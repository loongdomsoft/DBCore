<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Filesystem;

use DBCore\Filesystem\FilesystemManager;
use DBCore\Tests\TestCase;
use Illuminate\Support\Facades\Storage; // Storage::fake() 构造内存磁盘所需

/**
 * FilesystemManager 集成测试
 *
 * 验证 Filesystem 模块 MVP 的最小可运行能力：
 * - put()    写入文件
 * - get()    读取文件内容（含文件不存在时返回 null）
 * - exists() 判断文件是否存在
 * - delete() 删除文件（含幂等删除）
 *
 * 测试环境：使用 Laravel Storage::fake() 构造内存磁盘，
 * 无需真实 I/O，测试完毕后状态自动丢弃。
 *
 * 只覆盖基础设施能力，不涉及任何业务逻辑。
 */
class FilesystemManagerTest extends TestCase
{
    /**
     * FilesystemManager 被测实例
     */
    private FilesystemManager $manager;

    /**
     * 每个测试方法执行前：
     * 1. 向 config 注入 local 磁盘定义，确保 Registry 的 isDiskConfigured() 检查通过
     * 2. Storage::fake('local') 将 local 磁盘替换为内存 fake，隔离真实文件系统
     * 3. 从容器中解析 FilesystemManager（此时已绑定 fake 磁盘）
     */
    protected function setUp(): void
    {
        parent::setUp();

        // 确保 filesystems.disks.local 配置存在，避免 InvalidFilesystemDiskException
        $this->app['config']->set('filesystems.disks.local', [
            'driver' => 'local',
            'root'   => storage_path('app'),
        ]);

        // 替换为内存 fake 磁盘，所有 Storage::disk('local') 均命中 fake
        Storage::fake('local');

        $this->manager = $this->app->make(FilesystemManager::class);
    }

    // -----------------------------------------------------------------------
    // put()
    // -----------------------------------------------------------------------

    /**
     * put() 写入文件后，fake 磁盘上应可断言文件存在
     */
    public function test_put_writes_file_successfully(): void
    {
        $result = $this->manager->put('hello.txt', 'Hello DBCore');

        $this->assertTrue($result);
        $this->assertTrue($this->manager->exists('hello.txt'));
    }

    /**
     * put() 支持写入空字符串内容
     */
    public function test_put_writes_empty_content(): void
    {
        $result = $this->manager->put('empty.txt', '');

        $this->assertTrue($result);
        $this->assertTrue($this->manager->exists('empty.txt'));
    }

    /**
     * put() 支持按子目录路径写入，目录不存在时自动创建
     */
    public function test_put_creates_nested_directory(): void
    {
        $result = $this->manager->put('uploads/2026/file.txt', 'nested content');

        $this->assertTrue($result);
        $this->assertTrue($this->manager->exists('uploads/2026/file.txt'));
    }

    // -----------------------------------------------------------------------
    // get()
    // -----------------------------------------------------------------------

    /**
     * put() 写入后 get() 应返回完整内容
     */
    public function test_get_returns_file_contents(): void
    {
        $this->manager->put('readme.txt', 'DBCore Filesystem MVP');

        $contents = $this->manager->get('readme.txt');

        $this->assertSame('DBCore Filesystem MVP', $contents);
    }

    /**
     * get() 对不存在的文件应返回 null，而非抛出异常
     */
    public function test_get_returns_null_when_file_does_not_exist(): void
    {
        $contents = $this->manager->get('not_exists.txt');

        $this->assertNull($contents);
    }

    // -----------------------------------------------------------------------
    // exists()
    // -----------------------------------------------------------------------

    /**
     * put() 写入后 exists() 应返回 true
     */
    public function test_exists_returns_true_after_put(): void
    {
        $this->manager->put('exist.txt', 'data');

        $this->assertTrue($this->manager->exists('exist.txt'));
    }

    /**
     * 未写入的路径 exists() 应返回 false
     */
    public function test_exists_returns_false_when_file_not_present(): void
    {
        $this->assertFalse($this->manager->exists('ghost.txt'));
    }

    // -----------------------------------------------------------------------
    // delete()
    // -----------------------------------------------------------------------

    /**
     * delete() 删除已存在的文件后，exists() 应返回 false
     */
    public function test_delete_removes_existing_file(): void
    {
        $this->manager->put('to_delete.txt', 'bye');

        $result = $this->manager->delete('to_delete.txt');

        $this->assertTrue($result);
        $this->assertFalse($this->manager->exists('to_delete.txt'));
    }

    /**
     * delete() 对不存在的文件应幂等返回 true，不抛出异常
     */
    public function test_delete_returns_true_when_file_does_not_exist(): void
    {
        $result = $this->manager->delete('never_existed.txt');

        $this->assertTrue($result);
    }

    // -----------------------------------------------------------------------
    // 组合链路
    // -----------------------------------------------------------------------

    /**
     * 完整链路：put → exists → get → delete → exists 应依次符合预期
     */
    public function test_full_lifecycle_put_get_delete(): void
    {
        $path    = 'lifecycle.txt';
        $content = 'lifecycle test content';

        // 写入
        $this->manager->put($path, $content);
        $this->assertTrue($this->manager->exists($path));

        // 读取
        $this->assertSame($content, $this->manager->get($path));

        // 删除
        $this->manager->delete($path);
        $this->assertFalse($this->manager->exists($path));
        $this->assertNull($this->manager->get($path));
    }

    // -----------------------------------------------------------------------
    // url()
    // -----------------------------------------------------------------------

    /**
     * put() 写入后 url() 应返回非空字符串
     *
     * fake 磁盘的 url() 返回相对路径形式的字符串；
     * 此处只断言返回值不为空、包含文件名，不对具体 URL 格式做假设。
     */
    public function test_url_returns_non_empty_string_after_put(): void
    {
        $this->manager->put('avatar.png', 'image-data');

        $url = $this->manager->url('avatar.png');

        $this->assertIsString($url);
        $this->assertNotEmpty($url);
        $this->assertStringContainsString('avatar.png', $url);
    }
}
