<?php

declare(strict_types=1);

use DBCore\Tests\TestCase;

/*
|--------------------------------------------------------------------------
| 全局 Pest 配置
|--------------------------------------------------------------------------
|
| 为 Feature / Unit 目录下使用函数式风格编写的 Pest 测试注册默认 TestCase。
| 继承类风格的测试（extends TestCase）不受此影响，两种风格可共存。
|
*/

uses(TestCase::class)->in('Feature', 'Unit');
