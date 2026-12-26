# 多站点统计

组件使用 `site_id` 字段隔离不同站点的数据，默认值为 `0`（单站点场景）。配置支持固定值与闭包动态解析两种方式。

## 固定站点 ID

适合一个 ThinkPHP 应用只服务一个站点的情况：

```php
// config/spider.php
'site_id' => 1,
```

## 闭包动态解析

`site_id` 传入闭包时，参数为当前 `think\Request` 实例，返回值会被转为 `int`。

方式一：按请求参数解析

```php
'site_id' => function (\think\Request $request) {
    return (int) $request->param('site_id', 0);
},
```

方式二：按访问域名解析

```php
'site_id' => function (\think\Request $request) {
    return (int) cache('site_id_' . $request->host(), 0);
},
```

方式三：按子域名解析

```php
'site_id' => function (\think\Request $request) {
    $sub = explode('.', $request->host())[0] ?? '';
    return match ($sub) {
        'www'  => 1,
        'blog' => 2,
        default => 0,
    };
},
```

::: tip 闭包在何时执行
`site_id` 闭包只在命中蜘蛛且通过 `shouldRecord()` 过滤后，由 `Recorder::record()` 调用，普通用户请求不会触发，也不会产生额外开销。
:::

## 按站点查询统计

`stat()` 和 `trend()` 的第二个参数为 `?int $siteId`，传 `null`（默认）表示不限制站点，传整数则按站点筛选：

```php
use Initearth\ThinkSpider\Facade\Spider;

Spider::stat('', 1);        // 站点 1 今日统计
Spider::stat('2026-11-06', 2);
Spider::trend(30, 1);       // 站点 1 近 30 天趋势

Spider::get('baidu')->stat('', 1);
Spider::get('baidu')->trend(7, 1);
```

查询不限制站点时，按 `(site_id, spider, stat_date)` 唯一索引会有多条记录，但 `dailyStat()` 使用 `find()` 只取其中一条，因此**建议始终传入 `$siteId`**，或仅在单站点场景下省略该参数。

## 数据隔离说明

- `spider_visit` 与 `spider_stat` 都包含 `site_id` 字段。
- UV 去重按 `(spider, site_id, visit_date, ip_hash)` 判断，同一 IP 在不同站点各自计一次 UV。
- 日统计唯一索引为 `(site_id, spider, stat_date)`，不同站点的统计互不覆盖。
