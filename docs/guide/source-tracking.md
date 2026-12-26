# 来源关键字与外部链接

组件在蜘蛛访问统计之外，独立记录两类来源数据，分别存入两张表：

| 功能 | 独立表 | 说明 |
| --- | --- | --- |
| 搜索来源关键字 | `spider_keyword` | 从 Referer 解析的搜索词、来源搜索引擎、来源 URL |
| 来源外部链接 | `spider_source_link` | 搜索结果页或外部引荐页 URL、来源域名、来源类型、目标 URL |

两张表通过 `visit_id` 关联 `spider_visit` 明细（`visit_id = 0` 表示业务侧手动上报），并包含 `site_id`、`spider`、`visit_date`，与访问统计保持相同的多站点与日期维度。

## 工作原理

1. 蜘蛛请求命中后，`Recorder` 先记录访问明细与日统计。
2. `SourceRecorder` 解析 `Referer`：
   - 与当前访问主机相同或属于同一主域（站内跳转）时忽略。
   - 已知搜索引擎域名：标记 `source_type = search`，按该引擎的关键字参数提取搜索词，并记录 `search_engine`。
   - 其他外部域名：标记 `source_type = external`；若 URL 中含通用搜索参数（如 `q`、`wd`、`keyword`），仍可提取关键字并标记 `search`。
3. 只要来源不是站内，就向 `spider_source_link` 写入一条外部链接记录；若解析出非空关键字，再向 `spider_keyword` 写入一条关键字记录。
4. 解析与写入异常被独立捕获，不会影响访问明细与业务响应；`debug = true` 时会写入应用日志。

::: tip 关于 Referer 来源
搜索引擎蜘蛛抓取页面时通常不携带 Referer，因此自动解析主要覆盖携带 Referer 的蜘蛛、抓取工具与回源检查。若需要从搜索控制台、访问日志等渠道导入来源数据，可使用下方的手动上报 API。
:::

## 内置搜索引擎与关键字参数

| 引擎标识 | 域名后缀 | 关键字参数 |
| --- | --- | --- |
| `baidu` | `baidu.com`、`baidu.jp` | `wd`、`word`、`kw`、`key` |
| `google` | `google.com` 及各地区域名 | `q`、`query` |
| `bing` | `bing.com`、`bing.cn`、`msn.com` | `q` |
| `sogou` | `sogou.com` | `query`、`q`、`keyword` |
| `360` | `so.com`、`360.cn`、`haosou.com` | `q`、`query`、`wd` |
| `shenma` | `sm.cn`、`yisou.com` | `q`、`query`、`keyword` |
| `toutiao` | `toutiao.com`、`bytedance.com` | `keyword`、`q` |
| `yandex` | `yandex.com`、`yandex.ru`、`yandex.net`、`ya.ru` | `text`、`query` |

- 关键字支持 UTF-8 与 GBK：自动检测编码，非 UTF-8 时按 GBK 转换为 UTF-8（兼容百度旧版参数）。
- 内置引擎未取到关键字时，会再尝试 `source.fallback_params` 中的通用参数。

## 关闭或自定义解析

```php
// config/spider.php
'source' => [
    'enable' => true,
    'max_url_length' => 1000,
    'max_keyword_length' => 255,
    'fallback_params' => ['q', 'query', 'wd', 'keyword', 'word', 'kw', 'k', 'text'],

    // 覆盖内置引擎（按标识合并）或追加自定义搜索引擎
    'engines' => [
        'mysearch' => [
            'hosts'  => ['search.example.org'],
            'params' => ['s', 'keyword'],
        ],
    ],
],
```

需要完全关闭来源记录时，将 `source.enable` 设为 `false`；此时自动解析与手动上报均不写入两张来源表。

## 手动上报与查询

```php
use Initearth\ThinkSpider\Facade\Spider;

// 手动写入搜索来源关键字
Spider::recordKeyword('thinkphp 蜘蛛统计', 'https://www.baidu.com/s?wd=thinkphp', 'baidu', 1);

// 手动写入来源外部链接
Spider::recordSourceLink('https://example.org/blog/think-spider', 'https://www.example.com/article/1', 'external', 1);

// 仅解析 Referer，不写库（用于调试或自定义流程）
$parsed = Spider::parseReferer('https://www.google.com/search?q=thinkphp8', 'www.example.com');
// ['source_url' => ..., 'source_host' => 'www.google.com', 'source_type' => 'search', 'search_engine' => 'google', 'keyword' => 'thinkphp8']

// 按日期统计关键字 Top 20 与来源链接 Top 20
$keywords = Spider::keywords('', 1, 20);     // 今日，站点 1
$links = Spider::sourceLinks('2026-11-06');  // 指定日期，不限站点
```

`keywords()` 返回结构：

```php
[
    'date'  => '2026-11-07',
    'items' => [
        ['keyword' => 'thinkphp 蜘蛛统计', 'search_engine' => 'baidu', 'count' => 12],
    ],
]
```

`sourceLinks()` 返回结构：

```php
[
    'date'  => '2026-11-07',
    'items' => [
        [
            'source_url'  => 'https://www.baidu.com/s?wd=thinkphp',
            'source_host' => 'www.baidu.com',
            'source_type' => 'search',
            'count'       => 8,
        ],
    ],
]
```

`$limit` 范围为 `1 ~ 100`，`$siteId` 传 `null` 表示不限制站点。

## 已有项目升级

在已安装旧版数据表的数据库中直接执行 `database/spider.sql` 即可：两张新表使用 `CREATE TABLE IF NOT EXISTS`，不会影响原有 `spider_visit` 与 `spider_stat` 数据。若修改了表前缀，请同步为新表加上前缀；如自定义了 `tables` 配置，需补充 `keyword` 与 `source_link` 表名。

升级后执行 `php think spider:check`，确认两张新表状态为「正常」。
