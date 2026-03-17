<?php

declare(strict_types=1);

namespace DBCore\Admin;

/**
 * 后台上下文值对象
 *
 * 以不可变值对象的形式封装一次后台请求或操作所携带的完整上下文状态快照。
 * 描述"当前操作处于哪个面板、是谁在操作、使用什么语言和主题、导航是否启用"等基础环境信息。
 *
 * 字段说明：
 * - panelId           当前后台面板标识，例如 "admin"
 * - userId            当前操作者的唯一标识值；null 表示未认证访问
 * - locale            当前后台界面语言（BCP 47 标准），例如 "zh_CN"、"en"
 * - theme             当前后台主题标识，例如 "default"、"dark"
 * - navigationEnabled 是否启用侧边栏导航，某些嵌入场景或懒加载场景下可关闭
 * - extra             可扩展附加上下文数据，用于插件或扩展传递自定义上下文信息
 *
 * 设计说明：
 * - 不可变值对象，所有属性在构造后不可修改
 * - 提供 default() 工厂方法快速构建默认后台上下文
 * - AdminManager 在 boot 阶段构建并传递本对象至各模块的 boot() 方法
 * - 若需派生上下文变体（如切换主题），通过 with*() 方法返回新实例
 */
final class AdminContext
{
    /**
     * 构造后台上下文实例
     *
     * @param string               $panelId           当前后台面板标识
     * @param int|string|null      $userId            当前操作者唯一标识，null 表示未认证
     * @param string               $locale            当前界面语言，例如 "zh_CN"
     * @param string               $theme             当前主题标识，例如 "default"
     * @param bool                 $navigationEnabled 是否启用侧边栏导航
     * @param array<string, mixed> $extra             可扩展附加上下文数据
     */
    public function __construct(
        public readonly string          $panelId,
        public readonly int|string|null $userId,
        public readonly string          $locale            = 'zh_CN',
        public readonly string          $theme             = 'default',
        public readonly bool            $navigationEnabled = true,
        public readonly array           $extra             = [],
    ) {}

    /**
     * 工厂方法：构建默认后台上下文
     *
     * 适用于在无明确用户上下文时（如系统自动任务、测试）构建基础后台上下文。
     *
     * @param  string $panelId 面板标识，默认 "admin"
     * @return static
     */
    public static function default(string $panelId = 'admin'): static
    {
        return new static(
            panelId: $panelId,
            userId:  null,
        );
    }

    /**
     * 工厂方法：为指定用户构建后台上下文
     *
     * @param  int|string $userId  当前操作者唯一标识
     * @param  string     $panelId 面板标识，默认 "admin"
     * @param  string     $locale  界面语言，默认 "zh_CN"
     * @param  string     $theme   主题标识，默认 "default"
     * @return static
     */
    public static function forUser(
        int|string $userId,
        string $panelId = 'admin',
        string $locale  = 'zh_CN',
        string $theme   = 'default',
    ): static {
        return new static(
            panelId: $panelId,
            userId:  $userId,
            locale:  $locale,
            theme:   $theme,
        );
    }

    /**
     * 判断当前上下文是否携带已认证用户标识
     *
     * @return bool
     */
    public function isAuthenticated(): bool
    {
        return $this->userId !== null;
    }

    /**
     * 派生一个关闭了导航的新上下文实例
     *
     * 适用于嵌入式后台视图或不需要侧边栏的场景。
     *
     * @return static
     */
    public function withoutNavigation(): static
    {
        return new static(
            panelId:           $this->panelId,
            userId:            $this->userId,
            locale:            $this->locale,
            theme:             $this->theme,
            navigationEnabled: false,
            extra:             $this->extra,
        );
    }

    /**
     * 派生一个携带额外上下文数据的新实例
     *
     * 通过合并方式扩展 extra 数据，原始数据不受影响。
     *
     * @param  array<string, mixed> $extra 追加的附加上下文数据
     * @return static
     */
    public function withExtra(array $extra): static
    {
        return new static(
            panelId:           $this->panelId,
            userId:            $this->userId,
            locale:            $this->locale,
            theme:             $this->theme,
            navigationEnabled: $this->navigationEnabled,
            // 合并原有 extra 与新增数据，新增数据优先
            extra:             array_merge($this->extra, $extra),
        );
    }

    /**
     * 从 extra 数据中读取指定键的值
     *
     * @param  string $key     数据键名
     * @param  mixed  $default 键不存在时的默认值
     * @return mixed
     */
    public function getExtra(string $key, mixed $default = null): mixed
    {
        return $this->extra[$key] ?? $default;
    }
}
