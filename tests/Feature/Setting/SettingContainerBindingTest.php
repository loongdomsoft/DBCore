<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Setting;

use DBCore\Setting\Contracts\SettingManagerInterface;
use DBCore\Setting\Contracts\SettingRepositoryInterface;
use DBCore\Setting\Managers\SettingManager;
use DBCore\Setting\Repositories\ScopedSettingRepository;
use DBCore\Tests\TestCase;

/**
 * Setting 容器绑定测试
 *
 * 验证第三阶段新增的 Setting 契约接口可被 IoC 正确解析，
 * 且绑定到预期实现类。
 */
class SettingContainerBindingTest extends TestCase
{
    /**
     * SettingRepositoryInterface 应映射到 ScopedSettingRepository
     */
    public function test_scoped_setting_repository_contract_is_bound(): void
    {
        $repository = $this->app->make(SettingRepositoryInterface::class);

        $this->assertInstanceOf(ScopedSettingRepository::class, $repository);
    }

    /**
     * SettingManagerInterface 应映射到第三阶段 Manager 实现
     */
    public function test_setting_manager_contract_is_bound(): void
    {
        $manager = $this->app->make(SettingManagerInterface::class);

        $this->assertInstanceOf(SettingManager::class, $manager);
    }
}
