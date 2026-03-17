<?php

declare(strict_types=1);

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
 *
 * 方法一览：
 * - get()    读取指定键，键不存在时返回默认值
 * - set()    写入或更新指定键的配置值，可附带类型提示
 * - has()    判断指定键是否存在
 * - forget() 删除指定键
 * - all()    返回配置项快照，支持按前缀过滤
 */
interface SettingRepositoryInterface
{
    /**
     * 读取指定键的配置值
     *
     * 若键不存在则返回 $default 默认值。
     * 实现类应优先从缓存读取，以降低存储层查询压力。
     *
     * @param  string $key     配置键名，建议使用 "group.key" 格式
     * @param  mixed  $default 键不存在时的返回值
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * 写入或更新指定键的配置值
     *
     * 实现类应在写入后同步刷新对应缓存，
     * 确保下次 get() 能读取到最新值。
     *
     * $type 为可选的类型提示标识（如 'int'、'bool'、'json'、'string'），
     * 实现类可利用此信息在读取时进行自动类型转换。
     * 当前阶段作为扩展点预留，传入值不影响存储行为。
     *
     * @param string      $key   配置键名
     * @param mixed       $value 配置值，复杂类型将序列化后存储
     * @param string|null $type  类型提示（预留扩展点，当前阶段忽略）
     */
    public function set(string $key, mixed $value, ?string $type = null): void;

    /**
     * 判断指定键是否存在
     *
     * 返回 true 表示键已存在（即使值为 null），
     * 返回 false 表示键从未被写入过。
     *
     * @param string $key 配置键名
     */
    public function has(string $key): bool;

    /**
     * 删除指定键的配置项
     *
     * 若键不存在，实现类应静默忽略，不抛出异常。
     * 删除后同步清除相关缓存。
     *
     * @param string $key 配置键名
     */
    public function forget(string $key): void;

    /**
     * 返回配置项的扁平快照
     *
     * 返回格式为 "group.key" => value 的关联数组，
     * value 已完成反序列化，直接可用。
     * 实现类可对此方法的结果进行缓存，以减少数据库查询。
     *
     * 当传入 $prefix 时，仅返回键名以该前缀开头的条目。
     * 前缀匹配规则："group." 前缀精确匹配分组；
     * 不传或传 null 则返回全量快照。
     *
     * @param  string|null         $prefix 键名前缀过滤（可选），例如 "mail."
     * @return array<string, mixed>
     */
    public function all(?string $prefix = null): array;

    /**
     * 清除持久化缓存和内存缓存
     *
     * 清除实现类持有的全部缓存状态：
     * - 内存缓存（请求周期内二级缓存）
     * - Laravel Cache 持久化缓存快照（如已启用）
     *
     * 适用于测试场景、部署后强制刷新、多进程环境内缓存失效等场景。
     */
    public function clearCache(): void;
}
