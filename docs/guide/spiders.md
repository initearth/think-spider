# 蜘蛛识别与引擎规则

`SpiderManager::detect()` 按 `SpiderManager::SPIDERS` 中的固定顺序遍历已启用引擎，返回首个 `match($userAgent)` 为 `true` 的实例。所有引擎均继承 `AbstractSpider`，并复用 `QueryStat` 提供统计查询。

## 内置引擎

| 标识 | 名称 | 类 | 默认 UA 关键字（不区分大小写） |
| --- | --- | --- | --- |
| `baidu` | 百度蜘蛛 | `Spider\Baidu` | `Baiduspider` |
| `google` | Google 蜘蛛 | `Spider\Google` | `Googlebot`、`Google-InspectionTool` |
| `sogou` | 搜狗蜘蛛 | `Spider\Sogou` | `Sogou web/inst/spider/news/pic/video spider`、`SogouMobileBot`、`Sogou-Test-Spider` |
| `bing` | Bing 蜘蛛 | `Spider\Bing` | `bingbot`、`msnbot`、`BingPreview`、`adidxbot` |
| `shenma` | 神马蜘蛛 | `Spider\Shenma` | `YisouSpider`、`ShenmaSpider` |
| `toutiao` | 头条蜘蛛 | `Spider\Toutiao` | `Bytespider`、`ByteDanceMCP`、`ByteDance-Bot`、`TikTokSpider` |
| `360` | 360 蜘蛛 | `Spider\Qihoo` | `360Spider`、`HaosouSpider` |
| `yandex` | Yandex 蜘蛛 | `Spider\Yandex` | `YandexBot`、`YandexMobileBot`、`YandexImages`、`YandexVideo`、`YandexNews`、`YandexWebmaster` |

## 移动端与版本提取

| 标识 | 移动端 UA 规则 | 版本提取正则 |
| --- | --- | --- |
| `baidu` | `Mobile\s+Baiduspider` | `Baiduspider\/([\d.]+)` |
| `google` | `Googlebot-Mobile`、`Mobile\s+Googlebot` | `Googlebot\/([\d.]+)` |
| `sogou` | `SogouMobileBot` | `Sogou[^\/]*\/([\d.]+)` |
| `bing` | `bingbot.*Mobile`、`msnbot.*Mobile` | `(?:bingbot\|msnbot)\/([\d.]+)` |
| `shenma` | `YisouSpider`、`ShenmaSpider`（神马默认视作移动端） | `(?:YisouSpider\|ShenmaSpider)\/([\d.]+)` |
| `toutiao` | `Mobile`、`Android`、`iPhone` | `(?:Bytespider\|ByteDanceMCP\|ByteDance-Bot\|TikTokSpider)\/([\d.]+)` |
| `360` | `360Spider.*Mobile`、`HaosouSpider.*Mobile` | `(?:360Spider\|HaosouSpider)\/([\d.]+)` |
| `yandex` | `YandexMobileBot` | `Yandex\w*\/([\d.]+)` |

版本提取失败时 `version()` 返回空字符串，不影响访问记录。

## 扩展识别规则

在 `config/spider.php` 中可为任意引擎追加正则。所有正则都**必须带定界符**（如 `/.../i`）：

```php
'spiders' => [
    'baidu' => [
        'enable' => true,
        'name' => '百度蜘蛛',

        // 追加 UA 匹配规则，与内置规则合并
        'extra_patterns' => ['/MyBaiduCompatibleBot/i'],

        // 追加移动端判定规则，与内置规则合并
        'mobile_patterns' => ['/MyBaiduCompatibleBot.*Mobile/i'],

        // 覆盖内置版本提取正则；留空使用内置规则
        'version_pattern' => '/MyBaiduCompatibleBot\/([\d.]+)/i',
    ],

    // 关闭某个引擎的识别与统计
    'yandex' => [
        'enable' => false,
    ],
],
```

停用引擎后：`detect()` 不再匹配该引擎，`stat()` 与 `trend()` 也不会包含该引擎的数据，历史数据保留在数据库中不被删除。

## 真实性校验主机名后缀

各引擎默认的反向 DNS 主机名后缀见 [真实性校验](./verification.md) 中的配置表，可在 `verify.hosts` 中按引擎覆盖。

## 识别流程

1. 中间件 `SpiderRecord` 读取 `User-Agent` 请求头，为空则直接放行。
2. `SpiderManager::detect()` 遍历已启用引擎并调用 `match()`。
3. 未命中则直接执行业务控制器，不产生任何数据库操作。
4. 命中后先执行 `$next($request)` 获得响应，再调用 `record()` 写入访问明细与日统计。
