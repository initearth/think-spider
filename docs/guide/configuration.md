# 配置项参考

完整配置文件位于 `vendor/initearth/think-spider/config/spider.php`，复制到项目 `config/spider.php` 后按需修改。

组件在 `Service::register()` 中将项目配置与默认配置递归合并：只需填写要覆盖的键，未配置项沿用默认值。

## 全局配置

| 参数 | 默认值 | 说明 |
| --- | --- | --- |
| `enable` | `true` | 统计总开关，关闭后中间件不记录任何访问 |
| `auto_middleware` | `true` | 是否自动注册全局中间件 |
| `site_id` | `0` | 站点 ID；多站点项目可传闭包，参数为 `think\Request` |
| `connection` | `''` | 数据库连接名，留空使用默认连接 |
| `tables.visit` | `spider_visit` | 访问明细表名，不含前缀 |
| `tables.stat` | `spider_stat` | 日统计表名，不含前缀 |
| `tables.keyword` | `spider_keyword` | 来源关键字表名，不含前缀 |
| `tables.source_link` | `spider_source_link` | 来源外部链接表名，不含前缀 |
| `log_visit` | `true` | 是否记录访问明细；关闭后无法统计 UV |
| `stat_daily` | `true` | 是否维护日统计表 |
| `unique_uv` | `true` | 是否按 IP 去重统计 UV；关闭后 UV 恒为 0 |
| `record_methods` | `['GET','HEAD']` | 需要统计的请求方法，留空表示不限制 |
| `only_paths` | `[]` | 只统计匹配的路径，支持 `*` 通配 |
| `ignore_paths` | `[]` | 忽略的路径，支持 `*` 通配 |
| `ignore_ips` | `[]` | 忽略的 IP，精确匹配 |
| `debug` | `false` | 开启后写入异常会记录到应用日志 |

## 路径匹配规则

`only_paths` 与 `ignore_paths` 使用 `*` 通配，匹配对象为 `'/' . ltrim($request->pathinfo(), '/')`，忽略大小写：

```php
'only_paths' => ['/article/*', '/post/*'],
'ignore_paths' => ['/admin/*', '/api/*', '/health'],
```

匹配时 `*` 会被转换为 `.*` 并锚定首尾（`^...$`），因此 `/article/*` 可匹配 `/article/123` 与 `/article/123/comments`，但不匹配 `/article`。

过滤顺序为：`enable` → `record_methods` → `only_paths` → `ignore_paths` → `ignore_ips`。

## 来源解析配置

| 参数 | 默认值 | 说明 |
| --- | --- | --- |
| `source.enable` | `true` | 是否解析 Referer 并写入来源关键字与外部链接表 |
| `source.max_url_length` | `1000` | 来源 URL 与目标 URL 最大长度 |
| `source.max_keyword_length` | `255` | 搜索关键字最大长度 |
| `source.fallback_params` | `['q','query','wd','keyword','word','kw','k','text']` | 通用关键字查询参数 |
| `source.engines` | `[]` | 覆盖内置或追加自定义搜索引擎的域名与关键字参数 |

详细规则见 [来源关键字与外部链接](./source-tracking.md)。

## 真实性校验配置

| 参数 | 默认值 | 说明 |
| --- | --- | --- |
| `verify.enable` | `false` | 是否开启蜘蛛真实性校验 |
| `verify.cache_ttl` | `86400` | 校验结果缓存秒数 |
| `verify.check_forward` | `true` | 是否对主机名做正向解析验证 |
| `verify.discard_unverified` | `false` | 校验失败时是否丢弃记录 |
| `verify.hosts` | 见 [真实性校验](./verification.md) | 各引擎允许的主机名后缀 |

## 引擎配置

`spiders.{key}` 中 `{key}` 为 `baidu`、`google`、`sogou`、`bing`、`shenma`、`toutiao`、`360`、`yandex`：

| 参数 | 默认值 | 说明 |
| --- | --- | --- |
| `spiders.{key}.enable` | `true` | 是否启用该引擎 |
| `spiders.{key}.name` | 中文名 | 统计展示名称 |
| `spiders.{key}.extra_patterns` | `[]` | 追加 UA 正则，需带定界符 |
| `spiders.{key}.mobile_patterns` | `[]` | 追加移动端 UA 正则，需带定界符 |
| `spiders.{key}.version_pattern` | `''` | 版本提取正则，留空使用内置规则 |

## 清理配置

| 参数 | 默认值 | 说明 |
| --- | --- | --- |
| `clean.keep_days` | `90` | `spider:clean` 默认保留天数 |

## 完整示例

```php
<?php

return [
    'enable' => true,
    'auto_middleware' => true,
    'site_id' => function (\think\Request $request) {
        return (int) $request->param('site_id', 0);
    },
    'connection' => '',
    'tables' => [
        'visit'       => 'spider_visit',
        'stat'        => 'spider_stat',
        'keyword'     => 'spider_keyword',
        'source_link' => 'spider_source_link',
    ],
    'log_visit' => true,
    'stat_daily' => true,
    'unique_uv' => true,
    'record_methods' => ['GET', 'HEAD'],
    'only_paths' => [],
    'ignore_paths' => ['/admin/*', '/api/*'],
    'ignore_ips' => ['127.0.0.1'],
    'source' => [
        'enable' => true,
        'max_url_length' => 1000,
        'max_keyword_length' => 255,
        'fallback_params' => ['q', 'query', 'wd', 'keyword', 'word', 'kw', 'k', 'text'],
        'engines' => [],
    ],
    'verify' => [
        'enable' => false,
        'cache_ttl' => 86400,
        'check_forward' => true,
        'discard_unverified' => false,
    ],
    'spiders' => [
        'baidu' => [
            'enable' => true,
            'name' => '百度蜘蛛',
            'extra_patterns' => [],
            'mobile_patterns' => [],
            'version_pattern' => '',
        ],
        // 其他引擎...
    ],
    'clean' => [
        'keep_days' => 90,
    ],
    'debug' => false,
];
```

修改配置后执行 `php think spider:check` 核实；若生产环境启用了 OPcache，需重载 PHP-FPM 或重启 Web 服务。
