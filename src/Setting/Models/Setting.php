<?php

declare(strict_types=1);

namespace DBCore\Setting\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 系统配置 Eloquent 模型
 *
 * 映射 dbcore_settings 数据表，代表一条系统级键值配置记录。
 * 表结构由 2026_03_17_000001_create_core_settings_table 迁移定义。
 *
 * 字段说明：
 * - id           自增主键
 * - key          配置键名，全局唯一标识符
 * - value        配置值，以文本形式存储，读取时由 Repository 层负责反序列化
 * - type         配置值的数据类型标识，如 "string"、"int"、"bool"、"json"
 * - created_at   记录创建时间
 * - updated_at   记录最后更新时间
 *
 * 设计说明：
 * - 本模型只作为数据持久化载体，不承载任何配置读写业务逻辑
 * - 所有业务操作应通过 SettingRepository 进行，不要在外部直接调用此模型
 */
class Setting extends Model
{
    /**
     * 数据表名称
     *
     * 与 config('dbcore.setting.table') 默认值保持一致
     */
    protected $table = 'dbcore_settings';

    /**
     * 允许批量赋值的字段
     *
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'type',
    ];
}
