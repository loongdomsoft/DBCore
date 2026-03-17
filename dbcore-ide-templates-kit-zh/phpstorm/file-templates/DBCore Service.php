<?php

namespace ${NAMESPACE};

/**
 * ${NAME} 服务类
 *
 * ${DESCRIPTION:负责处理共享基础设施逻辑。}
 */
class ${NAME}
{
    /**
     * 根据键获取值
     *
     * @param string $key 配置键名
     * @param mixed $default 默认值
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        // 先从缓存或存储中读取数据
        return $default;
    }

    /**
     * 写入值
     *
     * @param string $key 配置键名
     * @param mixed $value 配置值
     * @return void
     */
    public function set(string $key, mixed $value): void
    {
        // 在这里补充保存与缓存刷新逻辑
    }
}
