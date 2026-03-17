<?php

namespace DBCore\Contracts;

/**
 * 系统设置存储契约接口
 *
 * 定义 DBCore Setting 模块对外暴露的键值存储标准契约。
 * 调用方只依赖本接口，不感知底层存储驱动（database / file），
 * 驱动替换时无需修改任何业务代码。
 *
 * 键名建议采用 "group.key" 格式以实现逻辑分组，
 * 例如 "mail.driver"、"auth.session_lifetime"。
 */
interface SettingRepositoryInterface
{
    /**
     * 读取指定键的配置值
     *
     * 若键不存在则返回 $default 默认值。
     * 实现类应优先从缓存读取，以降低存储层查询压力。
     *
     * @param  string  $key     配置键名，建议使用 "group.key" 格式
     * @param  mixed   $default 键不存在时的返回值
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * 写入或更新指定键的配置值
     *
     * 实现类应在写入后同步刷新对应缓存，
     * 确保下次 get() 能读取到最新值。
     *
     * @param  string  $key   配置键名
     * @param  mixed   $value 配置值，复杂类型将序列化后存储
     */
    public function set(string $key, mixed $value): void;

    /**
     * 判断指定键是否存在
     *
     * 返回 true 表示键已存在（即使值为 null），
     * 返回 false 表示键从未被写入过。
     *
     * @param  string  $key 配置键名
     */
    public function has(string $key): bool;
}
