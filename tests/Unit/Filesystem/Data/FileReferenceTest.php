<?php

declare(strict_types=1);

use DBCore\Filesystem\Data\FileReference;

/**
 * FileReference 单元测试
 *
 * 覆盖构造、getter、toArray。
 */
test('FileReference 构造与 getter 正确', function (): void {
    $ref = new FileReference(
        disk:       'local',
        path:       'uploads/avatar.jpg',
        visibility: 'public',
        metadata:   ['mime_type' => 'image/jpeg'],
    );

    expect($ref->getDisk())->toBe('local')
        ->and($ref->getPath())->toBe('uploads/avatar.jpg')
        ->and($ref->getVisibility())->toBe('public')
        ->and($ref->getMetadata())->toBe(['mime_type' => 'image/jpeg']);
});

test('FileReference 默认 visibility 为 private', function (): void {
    $ref = new FileReference('local', 'foo/bar.txt');

    expect($ref->getVisibility())->toBe('private')
        ->and($ref->getMetadata())->toBeEmpty();
});

test('FileReference toArray 结构正确', function (): void {
    $ref = new FileReference('local', 'path/to/file', 'private', ['size' => 1024]);

    $arr = $ref->toArray();

    expect($arr)->toHaveKeys(['disk', 'path', 'visibility', 'metadata'])
        ->and($arr['disk'])->toBe('local')
        ->and($arr['path'])->toBe('path/to/file')
        ->and($arr['visibility'])->toBe('private')
        ->and($arr['metadata'])->toBe(['size' => 1024]);
});
