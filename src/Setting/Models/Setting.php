<?php

declare(strict_types=1);

namespace DBCore\Setting\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 系统配置 Eloquent 模型
 *
 * 映射 core_settings 数据表，代表一条系统级键值配置记录。
 * 表结构由 2026_03_17_000001_create_core_settings_table 迁移定义。
 *
 * 字段说明：
 * - group        配置分组标识，如 "general"、"mail"、"auth"
 * - key          配置键名，在同一 group 内唯一
 * - value        配置值，以文本形式存储，读取时由 Repository 层负责反序列化
 * - is_encrypted 标记该字段是否在存储前经过加密，由 Repository 层控制加解密
 * - created_at   记录创建时间
 * - updated_at   记录最后更新时间
 *
 * 设计说明：
 * - 本模型只作为数据持久化载体，不承载任何配置读写业务逻辑
 * - 所有业务操作应通过 DatabaseSettingRepository 进行，不要直接在外部调用此模型
 * - 未来如需软删除或审计日志，可在此模型中按需引入对应 Trait
 */
class Setting extends Model
{
    /**
     * 数据表名称
     */
    protected $table = 'core_settings';

    /**
     * 允许批量赋值的字段
     *
     * value 字段存储序列化后的原始文本，加解密由 Repository 层负责处理，
     * 模型层不做任何自动转换，保持透明。
     *
     * @var list<string>
     */
    protected $fillable = [
        'group',
        'key',
        'value',
        'is_encrypted',
    ];

    /**
     * 字段类型转换声明
     *
     * is_encrypted 自动转换为 bool，减少上层手动类型判断。
     * value 字段不在此处声明为 array/json，由 Repository 统一处理，
     * 以便支持加密字段的透明解密流程。
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_encrypted' => 'boolean',
    ];

    /**
     * 按分组作用域：筛选指定 group 的配置项
     *
     * 示例：Setting::group('mail')->get()
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @param  string                                $group 分组标识
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeGroup(\Illuminate\Database\Eloquent\Builder $query, string $group): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('group', $group);
    }
}
