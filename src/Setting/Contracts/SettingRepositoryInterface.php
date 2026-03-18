<?php

declare(strict_types=1);

namespace DBCore\Setting\Contracts;

/**
 * 设置存储契约接口（作用域感知版）
 *
 * 封装设置值的读取、写入、删除操作，支持通过 scope 数组区分不同作用域下的值。
 *
 * 与 DBCore\Contracts\SettingRepositoryInterface 的区别：
 * - 本接口新增 $scope 参数，支持 system / app / plugin 级别的作用域隔离
 * - 旧接口保持向后兼容，供现有 ServiceProvider 绑定使用
 *
 * scope 数组格式约定（参见 SettingScopeType 注释）：
 * - system：['type' => 'system']
 * - app：   ['type' => 'app', 'app' => 'dbshop']
 * - plugin：['type' => 'plugin', 'plugin' => 'example-plugin']
 *
 * 实现类应负责将 scope 转换为存储层的键前缀或额外查询条件。
 */
interface SettingRepositoryInterface
{
    /**
     * 读取指定键在给定作用域下的配置值
     *
     * 键在当前作用域不存在时返回 null，不抛出异常。
     *
     * @param  string              $key   配置键名
     * @param  array<string, mixed> $scope 作用域数组
     * @return mixed
     */
    public function get(string $key, array $scope = []): mixed;

    /**
     * 写入或更新指定键在给定作用域下的配置值
     *
     * @param  string              $key   配置键名
     * @param  mixed               $value 配置值
     * @param  array<string, mixed> $scope 作用域数组
     * @return bool 写入是否成功
     */
    public function set(string $key, mixed $value, array $scope = []): bool;

    /**
     * 判断指定键在给定作用域下是否存在
     *
     * @param  string              $key   配置键名
     * @param  array<string, mixed> $scope 作用域数组
     */
    public function has(string $key, array $scope = []): bool;

    /**
     * 删除指定键在给定作用域下的配置项
     *
     * 键不存在时应静默忽略，返回 true。
     *
     * @param  string              $key   配置键名
     * @param  array<string, mixed> $scope 作用域数组
     * @return bool 删除操作是否成功执行
     */
    public function forget(string $key, array $scope = []): bool;
}
