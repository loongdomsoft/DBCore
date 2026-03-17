<?php

declare(strict_types=1);

use Loongdomsoft\DBCore\Support\Context\RequestContext;

if (! function_exists('dbcore_context')) {
    /**
     * 获取当前请求上下文实例
     */
    function dbcore_context(): RequestContext
    {
        return app(RequestContext::class);
    }
}

if (! function_exists('dbcore_version')) {
    /**
     * 获取 DBCore 版本号
     */
    function dbcore_version(): string
    {
        return \Loongdomsoft\DBCore\DBCore::VERSION;
    }
}
