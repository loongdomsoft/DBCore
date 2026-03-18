<?php

declare(strict_types=1);

use DBCore\Filesystem\Enums\FileVisibility;

/**
 * FileVisibility 枚举单元测试
 */
test('FileVisibility Public 值正确', function (): void {
    expect(FileVisibility::Public->value)->toBe('public')
        ->and(FileVisibility::Public->isPublic())->toBeTrue()
        ->and(FileVisibility::Public->isPrivate())->toBeFalse();
});

test('FileVisibility Private 值正确', function (): void {
    expect(FileVisibility::Private->value)->toBe('private')
        ->and(FileVisibility::Private->isPrivate())->toBeTrue()
        ->and(FileVisibility::Private->isPublic())->toBeFalse();
});

test('FileVisibility label 返回中文', function (): void {
    expect(FileVisibility::Public->label())->toBe('公开')
        ->and(FileVisibility::Private->label())->toBe('私有');
});
