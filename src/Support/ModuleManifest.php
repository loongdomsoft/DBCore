<?php

declare(strict_types=1);

namespace DBCore\Support;

use DBCore\Support\Enums\ModuleStatus;

/**
 * 模块清单值对象
 *
 * 用于描述 DBCore 某个模块的基础元数据，包括标识符、名称、
 * 版本号、描述以及当前状态。
 *
 * ModuleManifest 是一个不可变值对象，创建后状态只能通过 with* 方法
 * 派生新实例，原实例保持不变，适合在管道、日志、注册中心中安全传递。
 *
 * 设计原则：
 * - 只包含模块自身的元信息，不承载任何运行时业务逻辑
 * - 与具体模块实现解耦，可独立序列化与传输
 */
class ModuleManifest
{
    /**
     * 构造模块清单实例
     *
     * @param string       $identifier 模块唯一标识符，使用 snake_case，例如 "support"、"plugin"
     * @param string       $name       模块可读名称，例如 "Support 模块"
     * @param string       $version    模块版本号，遵循语义化版本规范 (SemVer)，例如 "1.0.0"
     * @param string       $description 模块简要描述
     * @param ModuleStatus $status     模块当前状态
     */
    public function __construct(
        protected readonly string       $identifier,
        protected readonly string       $name,
        protected readonly string       $version,
        protected readonly string       $description,
        protected readonly ModuleStatus $status = ModuleStatus::Pending,
    ) {}

    /**
     * 返回模块唯一标识符
     */
    public function identifier(): string
    {
        return $this->identifier;
    }

    /**
     * 返回模块可读名称
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * 返回模块版本号
     */
    public function version(): string
    {
        return $this->version;
    }

    /**
     * 返回模块描述
     */
    public function description(): string
    {
        return $this->description;
    }

    /**
     * 返回模块当前状态
     */
    public function status(): ModuleStatus
    {
        return $this->status;
    }

    /**
     * 判断模块是否处于可用状态
     */
    public function isAvailable(): bool
    {
        return $this->status->isAvailable();
    }

    /**
     * 派生一个具有新状态的模块清单实例
     *
     * 原实例保持不变，返回携带新状态的副本，遵循不可变值对象设计。
     */
    public function withStatus(ModuleStatus $status): static
    {
        return new static(
            identifier:  $this->identifier,
            name:        $this->name,
            version:     $this->version,
            description: $this->description,
            status:      $status,
        );
    }

    /**
     * 派生一个具有新版本号的模块清单实例
     */
    public function withVersion(string $version): static
    {
        return new static(
            identifier:  $this->identifier,
            name:        $this->name,
            version:     $version,
            description: $this->description,
            status:      $this->status,
        );
    }

    /**
     * 以数组形式返回清单快照，适用于序列化、日志或 JSON 输出
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'identifier'  => $this->identifier,
            'name'        => $this->name,
            'version'     => $this->version,
            'description' => $this->description,
            'status'      => $this->status->value,
        ];
    }
}
