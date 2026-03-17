<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Support\Traits;

use Illuminate\Support\Carbon;

/**
 * 时间戳辅助 Trait
 *
 * 提供 created_at / updated_at 标准时间戳属性的基础读写能力。
 */
trait HasTimestamps
{
    /**
     * 获取创建时间
     */
    public function getCreatedAt(): ?Carbon
    {
        return isset($this->created_at) ? Carbon::parse($this->created_at) : null;
    }

    /**
     * 获取更新时间
     */
    public function getUpdatedAt(): ?Carbon
    {
        return isset($this->updated_at) ? Carbon::parse($this->updated_at) : null;
    }
}
