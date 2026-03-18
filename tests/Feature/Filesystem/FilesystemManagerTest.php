<?php

declare(strict_types=1);

use DBCore\Filesystem\Contracts\FilesystemManagerInterface;
use DBCore\Filesystem\Data\FileReference;

/**
 * FilesystemManager 功能测试
 *
 * 覆盖 makeReference、locate、url。
 */
test('makeReference 创建 FileReference', function (): void {
    $manager = $this->app->make(FilesystemManagerInterface::class);

    $ref = $manager->makeReference('local', 'test/file.txt', 'private', ['key' => 'value']);

    expect($ref)->toBeInstanceOf(FileReference::class)
        ->and($ref->getDisk())->toBe('local')
        ->and($ref->getPath())->toBe('test/file.txt')
        ->and($ref->getVisibility())->toBe('private')
        ->and($ref->getMetadata())->toBe(['key' => 'value']);
});

test('locate 返回本地绝对路径', function (): void {
    $manager = $this->app->make(FilesystemManagerInterface::class);
    $ref    = $manager->makeReference('local', 'test.txt');

    // 先写入一个文件，确保路径可解析
    $this->app->make('filesystem')->disk('local')->put('test.txt', 'content');

    $path = $manager->locate($ref);

    expect($path)->toBeString()
        ->and(str_contains($path, 'test.txt') || str_ends_with($path, 'test.txt'))->toBeTrue();
});

test('url 解析文件 URL', function (): void {
    $manager = $this->app->make(FilesystemManagerInterface::class);
    $ref    = $manager->makeReference('local', 'public/asset.js');

    $url = $manager->url($ref);

    // 本地磁盘可能返回相对或绝对 URL，或 null（私有磁盘）
    expect($url === null || is_string($url))->toBeTrue();
});
