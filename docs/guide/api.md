# 统计 API

组件通过容器绑定 `SpiderManager`（服务标识 `think-spider`），并提供 `Initearth\ThinkSpider\Facade\Spider` 门面。所有 Facade 静态方法均转发到 `SpiderManager` 的同名方法。

## Facade 方法一览

| 方法 | 返回 | 说明 |
| --- | --- | --- |
| `enabled()` | `bool` | 统计总开关是否开启 |
| `debug()` | `bool` | 是否开启调试日志 |
| `all()` | `array` | 全部 8 个引擎实例（含停用的） |
| `spiders()` | `array` | 已启用的引擎实例，键为引擎标识 |
| `get(string $key)` | `?AbstractSpider` | 获取指定已启用引擎实例，不存在或停用返回 `null` |
| `detect(string $userAgent)` | `?AbstractSpider` | 根据 User-Agent 识别首个匹配的引擎 |
| `isSpider(string $userAgent)` | `bool` | 判断 User-Agent 是否为已启用的蜘蛛 |
| `shouldRecord(Request $request)` | `bool` | 判断请求是否满足采集过滤条件 |
| `record(Request $request, AbstractSpider $spider, ?Response $response = null)` | `?SpiderVisit` | 手动写入访问记录并更新日统计 |
| `stat(string $date = '', ?int $siteId = null)` | `array` | 指定日期的全部引擎汇总统计 |
| `trend(int $days = 7, ?int $siteId = null)` | `array` | 近 N 天全部引擎趋势 |
| `parseReferer(string $referer, string $currentHost = '')` | `array` | 解析 Referer 中的来源关键字与外部链接 |
| `keywords(string $date = '', ?int $siteId = null, int $limit = 20)` | `array` | 指定日期搜索来源关键字 Top N |
| `sourceLinks(string $date = '', ?int $siteId = null, int $limit = 20)` | `array` | 指定日期来源外部链接 Top N |
| `recordKeyword(string $keyword, string $sourceUrl = '', string $searchEngine = '', ?int $siteId = null)` | `?SpiderKeyword` | 手动写入一条来源关键字 |
| `recordSourceLink(string $sourceUrl, string $targetUrl = '', string $sourceType = 'external', ?int $siteId = null)` | `?SpiderSourceLink` | 手动写入一条来源外部链接 |

## 汇总统计 `stat()`

```php
use Initearth\ThinkSpider\Facade\Spider;

$today = Spider::stat();                    // 今日，不限站点
$day   = Spider::stat('2026-11-06');        // 指定日期
$site  = Spider::stat('', 1);               // 今日，site_id = 1
$both  = Spider::stat('2026-11-06', 1);     // 指定日期与站点
```

`$date` 传空字符串时使用服务器当前日期 `date('Y-m-d')`；`$siteId` 传 `null` 表示不限制站点。

返回结构：

```php
[
    'date'  => '2026-11-07',
    'total' => ['pv' => 128, 'uv' => 96, 'mobile_pv' => 32],
    'spiders' => [
        'baidu' => [
            'spider'    => 'baidu',
            'name'      => '百度蜘蛛',
            'date'      => '2026-11-07',
            'pv'        => 60,
            'uv'        => 45,
            'mobile_pv' => 12,
        ],
        // 其他已启用的引擎...
    ],
]
```

`total` 为 `spiders` 各项之和。其中 `total.uv` 是各引擎 UV 的总和，同一 IP 访问多个引擎时会分别计数，并非全站去重 IP 数。

## 趋势统计 `trend()`

```php
$trend = Spider::trend(7);          // 近 7 天全部引擎
$trend = Spider::trend(30, 1);      // 近 30 天，site_id = 1
```

天数会被限制在 `1 ~ 90` 之间。返回结构：

```php
[
    'days' => 7,
    'spiders' => [
        'baidu' => [
            'spider' => 'baidu',
            'name'   => '百度蜘蛛',
            'days'   => 7,
            'items'  => [
                ['date' => '2026-11-01', 'pv' => 60, 'uv' => 45, 'mobile_pv' => 12],
                // 按日期从早到晚排列，无数据的日期补 0
            ],
        ],
        // ...
    ],
]
```

## 单引擎统计

每个引擎类都提供 `stat()`、`trend()`、`match()`、`version()`、`mobile()` 等方法：

```php
use Initearth\ThinkSpider\Facade\Spider;

$baidu = Spider::get('baidu');

$baidu->stat();                  // ['spider' => 'baidu', 'name' => '百度蜘蛛', 'date' => ..., 'pv' => ..., 'uv' => ..., 'mobile_pv' => ...]
$baidu->stat('2026-11-06', 1);
$baidu->trend(30);
$baidu->trend(30, 1);

$baidu->match('Mozilla/5.0 (compatible; Baiduspider/2.0; ...)'); // bool
$baidu->version('Mozilla/5.0 (compatible; Baiduspider/2.0; ...)'); // '2.0'
$baidu->mobile('Mozilla/5.0 ... Mobile Baiduspider');             // bool
$baidu->key();    // 'baidu'
$baidu->name();   // '百度蜘蛛'
$baidu->enabled();// true
```

也可以直接实例化引擎类，无需经过容器：

```php
use Initearth\ThinkSpider\Spider\Baidu;

$baidu = new Baidu(['name' => '自定义百度蜘蛛']);
$baidu->match($userAgent);
$baidu->stat();
$baidu->trend(30);
```

::: tip 自定义实例与站点隔离
直接 `new Baidu()` 实例化时，`QueryStat` 通过 `SpiderStat` 模型读取配置，因此仍遵循项目的 `tables` 与 `connection` 配置；但 `name()` 与匹配规则只使用构造时传入的数组，不会合并 `config/spider.php` 中 `spiders.baidu` 的配置。
:::

## 识别与手动记录

```php
use Initearth\ThinkSpider\Facade\Spider;

$spider = Spider::detect($userAgent);       // 返回首个匹配的已启用引擎，或 null
if (Spider::isSpider($userAgent)) {
    // 是蜘蛛访问
}

// 手动记录一次访问（自动检查 shouldRecord 过滤条件）
$visit = Spider::record(request(), $spider);
```

中间件 `SpiderRecord` 在响应生成后调用 `record()`，写入失败时会被异常捕获；仅当 `debug = true` 时错误才写入应用日志，不会影响正常业务响应。

## 来源关键字与外部链接

```php
use Initearth\ThinkSpider\Facade\Spider;

// 解析 Referer（不写库）
$parsed = Spider::parseReferer(
    'https://www.baidu.com/s?wd=thinkphp%20%E8%9C%98%E8%9B%9B',
    'www.example.com'
);

// 手动上报来源数据
Spider::recordKeyword('thinkphp 蜘蛛', 'https://www.baidu.com/s?wd=thinkphp', 'baidu', 1);
Spider::recordSourceLink('https://example.org/blog', 'https://www.example.com/article/1', 'external', 1);

// 查询当日 Top N
$keywords = Spider::keywords('', 1, 20);
$links = Spider::sourceLinks('', 1, 20);
```

详细解析规则、返回结构与配置见 [来源关键字与外部链接](./source-tracking.md)。

## 控制器示例

```php
<?php

namespace app\controller;

use Initearth\ThinkSpider\Facade\Spider as SpiderFacade;

class Spider
{
    public function index()
    {
        return json(SpiderFacade::stat(
            (string) request()->param('date', ''),
            request()->has('site_id') ? (int) request()->param('site_id') : null
        ));
    }

    public function baidu()
    {
        return json(SpiderFacade::get('baidu')->stat(
            (string) request()->param('date', '')
        ));
    }

    public function trend()
    {
        return json(SpiderFacade::trend((int) request()->param('days', 7)));
    }
}
```

## 容器服务

组件在注册时绑定了两个服务标识，可从容器直接取用：

```php
$manager = app('think-spider');                                     // SpiderManager
$manager = app(\Initearth\ThinkSpider\SpiderManager::class);        // 同上
```
