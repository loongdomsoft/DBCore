<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Tests\Unit\Setting;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Loongdomsoft\DBCore\Setting\Contracts\SettingRepositoryContract;
use Loongdomsoft\DBCore\Setting\SettingManager;
use Loongdomsoft\DBCore\Tests\TestCase;

/**
 * SettingManager 单元测试
 */
class SettingManagerTest extends TestCase
{
    private SettingManager $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $repository = new class implements SettingRepositoryContract {
            private array $data = [];

            public function get(string $key, mixed $default = null): mixed
            {
                return $this->data[$key] ?? $default;
            }

            public function set(string $key, mixed $value): void
            {
                $this->data[$key] = $value;
            }

            public function has(string $key): bool
            {
                return array_key_exists($key, $this->data);
            }

            public function forget(string $key): void
            {
                unset($this->data[$key]);
            }

            public function all(): array
            {
                return $this->data;
            }

            public function setMany(array $settings): void
            {
                foreach ($settings as $key => $value) {
                    $this->data[$key] = $value;
                }
            }
        };

        $cache = new CacheRepository(new ArrayStore());
        $this->manager = new SettingManager(
            repository: $repository,
            cacheRepository: $cache,
            cacheEnabled: false,
        );
    }

    public function test_can_set_and_get_setting(): void
    {
        $this->manager->set('site_name', 'DBCore');
        $this->assertSame('DBCore', $this->manager->get('site_name'));
    }

    public function test_get_returns_default_for_missing_key(): void
    {
        $result = $this->manager->get('missing', 'fallback');
        $this->assertSame('fallback', $result);
    }

    public function test_has_returns_true_for_existing_key(): void
    {
        $this->manager->set('key', 'value');
        $this->assertTrue($this->manager->has('key'));
    }

    public function test_has_returns_false_for_missing_key(): void
    {
        $this->assertFalse($this->manager->has('nonexistent'));
    }

    public function test_forget_removes_key(): void
    {
        $this->manager->set('temp', 'data');
        $this->manager->forget('temp');
        $this->assertFalse($this->manager->has('temp'));
    }

    public function test_set_many_sets_multiple_settings(): void
    {
        $this->manager->setMany(['a' => 1, 'b' => 2]);
        $this->assertSame(1, $this->manager->get('a'));
        $this->assertSame(2, $this->manager->get('b'));
    }

    public function test_all_returns_all_settings(): void
    {
        $this->manager->set('x', 10);
        $this->manager->set('y', 20);
        $all = $this->manager->all();
        $this->assertSame(10, $all['x']);
        $this->assertSame(20, $all['y']);
    }
}
