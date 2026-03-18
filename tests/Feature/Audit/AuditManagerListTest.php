<?php

declare(strict_types=1);

use DBCore\Audit\Contracts\AuditManagerInterface;
use DBCore\Audit\Data\AuditRecordData;

/**
 * AuditManager all 功能测试
 *
 * 覆盖 all() 返回记录列表、过滤条件生效。
 */
beforeEach(function (): void {
    $this->runPackageMigrations();
});

test('all 返回空数组当无记录', function (): void {
    $manager = $this->app->make(AuditManagerInterface::class);

    $records = $manager->all();

    expect($records)->toBeArray()->toBeEmpty();
});

test('all 返回已写入的记录列表', function (): void {
    $manager = $this->app->make(AuditManagerInterface::class);

    $manager->recordAction('plugin', 'enable', 'Plugin', 'vendor/a');
    $manager->recordAction('plugin', 'disable', 'Plugin', 'vendor/b');
    $manager->recordAction('setting', 'update', 'Setting', 'general.name');

    $records = $manager->all();

    expect($records)->toHaveCount(3);

    $modules = array_map(fn (AuditRecordData $r) => $r->getModule(), $records);
    expect($modules)->toContain('plugin', 'setting');
});

test('all 支持 module 过滤', function (): void {
    $manager = $this->app->make(AuditManagerInterface::class);

    $manager->recordAction('plugin', 'enable', null, null);
    $manager->recordAction('setting', 'update', null, null);
    $manager->recordAction('plugin', 'disable', null, null);

    $records = $manager->all(['module' => 'plugin']);

    expect($records)->toHaveCount(2);
    foreach ($records as $r) {
        expect($r->getModule())->toBe('plugin');
    }
});
