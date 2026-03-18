<?php

declare(strict_types=1);

use DBCore\Setting\Data\SettingDefinition;

/**
 * SettingDefinition 单元测试
 *
 * 覆盖构造、getter 以及 toArray() 的结构输出。
 */

test('SettingDefinition 构造参数被正确保存', function (): void {
    $definition = new SettingDefinition(
        key:      'general.site_name',
        group:    'general',
        label:    '站点名称',
        type:     'string',
        default:  'DBCore',
        scope:    ['type' => 'system'],
        nullable: false,
        visible:  true,
        metadata: ['hint' => '用于站点标题显示'],
    );

    expect($definition->getKey())->toBe('general.site_name')
        ->and($definition->getGroup())->toBe('general')
        ->and($definition->getLabel())->toBe('站点名称')
        ->and($definition->getType())->toBe('string')
        ->and($definition->getDefault())->toBe('DBCore')
        ->and($definition->getScope())->toBe(['type' => 'system'])
        ->and($definition->isNullable())->toBeFalse()
        ->and($definition->isVisible())->toBeTrue()
        ->and($definition->getMetadata())->toBe(['hint' => '用于站点标题显示']);
});

test('SettingDefinition toArray 输出结构正确', function (): void {
    $definition = new SettingDefinition(
        key:      'general.enabled',
        group:    'general',
        label:    '是否启用',
        type:     'boolean',
        default:  true,
        scope:    ['type' => 'app', 'app' => 'dbshop'],
        nullable: false,
        visible:  true,
        metadata: ['ui' => 'toggle'],
    );

    expect($definition->toArray())->toBe([
        'key'      => 'general.enabled',
        'group'    => 'general',
        'label'    => '是否启用',
        'type'     => 'boolean',
        'default'  => true,
        'scope'    => ['type' => 'app', 'app' => 'dbshop'],
        'nullable' => false,
        'visible'  => true,
        'metadata' => ['ui' => 'toggle'],
    ]);
});
