<?php

declare(strict_types=1);

use DBCore\Support\Results\OperationResult;

/**
 * OperationResult 单元测试
 *
 * 验证平台统一操作结果对象的构造、状态判断、数据访问与序列化行为。
 */

test('success() 返回成功状态', function (): void {
    $result = OperationResult::success('操作成功', ['id' => 1], ['duration' => '10ms']);

    expect($result->isSuccess())->toBeTrue()
        ->and($result->getStatus())->toBe('success')
        ->and($result->getMessage())->toBe('操作成功')
        ->and($result->getData())->toBe(['id' => 1])
        ->and($result->getMeta())->toBe(['duration' => '10ms']);
});

test('failure() 返回失败状态', function (): void {
    $result = OperationResult::failure('配置缺失', ['key' => 'app.name']);

    expect($result->isSuccess())->toBeFalse()
        ->and($result->getStatus())->toBe('failure')
        ->and($result->getMessage())->toBe('配置缺失')
        ->and($result->getData())->toBe(['key' => 'app.name']);
});

test('skipped() 返回跳过状态且 isSuccess 为 true', function (): void {
    $result = OperationResult::skipped('插件已启用，跳过重复安装');

    // skipped 语义上不计为失败
    expect($result->isSuccess())->toBeTrue()
        ->and($result->getStatus())->toBe('skipped')
        ->and($result->getMessage())->toBe('插件已启用，跳过重复安装');
});

test('success() 无参数时使用默认值', function (): void {
    $result = OperationResult::success();

    expect($result->isSuccess())->toBeTrue()
        ->and($result->getMessage())->toBe('')
        ->and($result->getData())->toBe([])
        ->and($result->getMeta())->toBe([]);
});

test('toArray() 输出结构与字段顺序稳定', function (): void {
    $result = OperationResult::success('ok', ['foo' => 'bar'], ['trace' => 'abc']);

    expect($result->toArray())->toBe([
        'success' => true,
        'status'  => 'success',
        'message' => 'ok',
        'data'    => ['foo' => 'bar'],
        'meta'    => ['trace' => 'abc'],
    ]);
});

test('failure() toArray() 包含 success=false', function (): void {
    $result = OperationResult::failure('出错了');

    expect($result->toArray())->toMatchArray([
        'success' => false,
        'status'  => 'failure',
        'message' => '出错了',
    ]);
});
