<?php

declare(strict_types=1);

namespace DBCore\Plugin\Data;

/**
 * 插件声明信息数据对象
 *
 * 以轻量不可变值对象的形式承载插件的元数据声明，
 * 包括名称、版本、描述、依赖声明、服务提供者列表及附加元数据。
 *
 * 适用场景：
 * - 从 manifest.json / composer.json 解析插件声明
 * - 在 PluginManager 中传递插件注册信息
 * - 序列化持久化或输出给外部调用方
 *
 * 设计原则：
 * - 纯数据容器，不承载任何执行逻辑
 * - 所有属性只读，禁止外部直接修改
 * - toArray() 结构保持稳定，字段名不随业务随意变更
 */
class PluginManifest
{
    /**
     * 构造插件声明信息实例
     *
     * @param string               $name         插件唯一名称，建议格式 vendor/plugin-name
     * @param string               $version      版本号，遵循 SemVer 规范，默认 1.0.0
     * @param string               $description  插件简要描述
     * @param array<int, string>   $dependencies 依赖的其他插件名称列表
     * @param array<int, string>   $providers    插件注册的 ServiceProvider 全限定类名列表
     * @param array<string, mixed> $metadata     可扩展的附加元数据，如最低核心版本要求
     */
    public function __construct(
        protected readonly string $name,
        protected readonly string $version      = '1.0.0',
        protected readonly string $description  = '',
        protected readonly array  $dependencies = [],
        protected readonly array  $providers    = [],
        protected readonly array  $metadata     = [],
    ) {}

    /**
     * 从关联数组构建 PluginManifest 实例
     *
     * 适用于从 manifest.json、数据库 meta 列或测试 fixture 中批量构建清单对象。
     *
     * @param  array<string, mixed> $data
     * @return static
     */
    public static function fromArray(array $data): static
    {
        return new static(
            name:         (string) ($data['name'] ?? ''),
            version:      (string) ($data['version'] ?? '1.0.0'),
            description:  (string) ($data['description'] ?? ''),
            dependencies: (array)  ($data['dependencies'] ?? []),
            providers:    (array)  ($data['providers'] ?? []),
            metadata:     (array)  ($data['metadata'] ?? []),
        );
    }

    /**
     * 返回插件唯一名称
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * 返回插件版本号
     */
    public function getVersion(): string
    {
        return $this->version;
    }

    /**
     * 返回插件简要描述
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * 返回依赖声明列表
     *
     * @return array<int, string>
     */
    public function getDependencies(): array
    {
        return $this->dependencies;
    }

    /**
     * 返回 ServiceProvider 类名列表
     *
     * @return array<int, string>
     */
    public function getProviders(): array
    {
        return $this->providers;
    }

    /**
     * 返回附加元数据
     *
     * @return array<string, mixed>
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    /**
     * 判断插件是否声明了依赖
     */
    public function hasDependencies(): bool
    {
        return ! empty($this->dependencies);
    }

    /**
     * 以稳定结构的关联数组导出清单内容
     *
     * 字段名不应随业务随意变更，下游序列化/持久化依赖此结构。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name'         => $this->name,
            'version'      => $this->version,
            'description'  => $this->description,
            'dependencies' => $this->dependencies,
            'providers'    => $this->providers,
            'metadata'     => $this->metadata,
        ];
    }
}
