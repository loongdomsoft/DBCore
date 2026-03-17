<?php

declare(strict_types=1);

namespace DBCore\Admin;

use InvalidArgumentException;

/**
 * 面板注册表
 *
 * 维护 DBCore Admin 后台中所有已注册的 Filament 面板配置。
 * 作为轻量内存注册中心，提供面板的注册、查询与遍历能力。
 *
 * 职责说明：
 * - 管理面板唯一标识（panelId）及其配置项的注册
 * - 提供面板配置的查询、存在性判断与全量读取
 * - 不承载模块生命周期、导航收集等其他职责，保持单一职责
 *
 * 设计说明：
 * - 以单例形式绑定至 IoC 容器，由 AdminManager 持有
 * - 面板配置为开放结构（关联数组），宿主可按需扩展字段
 * - 当前阶段与 Filament PanelProvider 的深度联动预留至后续版本
 */
class PanelRegistry
{
    /**
     * 已注册的面板配置集合
     *
     * 键为 panelId，值为面板配置关联数组。
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $panels = [];

    /**
     * 注册一个面板配置
     *
     * 同一 panelId 不允许重复注册；若需更新配置请先调用 forget() 再重新注册。
     *
     * @param  string               $panelId 面板唯一标识符，建议小写 snake_case，例如 "admin"
     * @param  array<string, mixed> $config  面板配置项（可选，当前阶段预留扩展）
     * @throws InvalidArgumentException 面板标识重复时
     */
    public function register(string $panelId, array $config = []): void
    {
        // 禁止重复注册，确保注册表状态一致性
        if (isset($this->panels[$panelId])) {
            throw new InvalidArgumentException(
                "Admin 面板 [{$panelId}] 已注册，不允许重复注册。请先调用 forget() 移除后再注册。"
            );
        }

        $this->panels[$panelId] = $config;
    }

    /**
     * 获取指定面板的配置项
     *
     * @param  string $panelId 面板标识符
     * @return array<string, mixed>|null 未注册时返回 null
     */
    public function get(string $panelId): ?array
    {
        return $this->panels[$panelId] ?? null;
    }

    /**
     * 判断指定面板是否已注册
     *
     * @param  string $panelId 面板标识符
     * @return bool
     */
    public function has(string $panelId): bool
    {
        return isset($this->panels[$panelId]);
    }

    /**
     * 返回所有已注册的面板配置集合
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->panels;
    }

    /**
     * 返回所有已注册的面板标识列表
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return array_keys($this->panels);
    }

    /**
     * 移除指定面板的注册记录
     *
     * 若指定面板未注册，则静默忽略（不抛出异常）。
     *
     * @param  string $panelId 面板标识符
     */
    public function forget(string $panelId): void
    {
        unset($this->panels[$panelId]);
    }

    /**
     * 清空所有已注册的面板配置
     *
     * 通常用于测试环境重置注册表状态，生产环境慎用。
     */
    public function flush(): void
    {
        $this->panels = [];
    }
}
