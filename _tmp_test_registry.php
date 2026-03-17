<?php
require 'vendor/autoload.php';

use DBCore\Plugin\PluginRegistry;

$registry = new PluginRegistry();

// alias 为空时静默跳过
$registry->add(['name' => 'Bad Plugin']);
assert($registry->count() === 0, 'alias 为空应被跳过');

// 正常 add()
$registry->add([
    'identifier'  => 'demo/plugin',
    'name'        => 'Demo Plugin',
    'version'     => '1.0.0',
    'description' => '一个测试插件',
    'dependencies' => [],
    'extra'       => ['providers' => ['Demo\\DemoServiceProvider'], 'path' => '/tmp/demo'],
]);
assert($registry->count() === 1);
assert($registry->has('demo/plugin') === true);
assert($registry->has('not/exist') === false);

// find()
$found = $registry->find('demo/plugin');
assert($found !== null);
assert($found['name'] === 'Demo Plugin');
assert($registry->find('not/exist') === null);

// set() 批量覆盖
$registry->set([
    ['identifier' => 'core/auth', 'name' => 'Core Auth', 'version' => '1.0.0', 'dependencies' => [], 'extra' => []],
    ['identifier' => 'core/setting', 'name' => 'Core Setting', 'version' => '1.0.0', 'dependencies' => [], 'extra' => []],
    ['name' => 'No Alias'],
]);
assert($registry->count() === 2, 'set() 后应有 2 条');
assert($registry->has('demo/plugin') === false, 'set() 应清除旧数据');

// all()
$all = $registry->all();
assert(array_key_exists('core/auth', $all));
assert(array_key_exists('core/setting', $all));

// clear()
$registry->clear();
assert($registry->count() === 0);

echo "All assertions passed.\n";
