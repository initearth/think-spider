# initearth/think-spider

ThinkPHP 8 搜索引擎蜘蛛访问统计组件，自动识别并记录各大搜索引擎蜘蛛的访问，提供按引擎、按日期、按站点的统计数据。

在线文档：**<https://initearth.github.io/think-spider/>**（文档源码位于 `docs/`，基于 VitePress）

## 支持的搜索引擎

| 引擎 | 标识 | 类 |
| --- | --- | --- |
| 百度蜘蛛（Baiduspider） | `baidu` | `Initearth\ThinkSpider\Spider\Baidu` |
| Google 蜘蛛（Googlebot） | `google` | `Initearth\ThinkSpider\Spider\Google` |
| 搜狗蜘蛛（Sogou） | `sogou` | `Initearth\ThinkSpider\Spider\Sogou` |
| Bing 蜘蛛（Bingbot/Msnbot） | `bing` | `Initearth\ThinkSpider\Spider\Bing` |
| 神马蜘蛛（YisouSpider） | `shenma` | `Initearth\ThinkSpider\Spider\Shenma` |
| 头条蜘蛛（Bytespider/ByteDanceMCP） | `toutiao` | `Initearth\ThinkSpider\Spider\Toutiao` |
| 360 蜘蛛（360Spider） | `360` | `Initearth\ThinkSpider\Spider\Qihoo` |
| Yandex 蜘蛛（YandexBot） | `yandex` | `Initearth\ThinkSpider\Spider\Yandex` |

每个引擎独立一个类文件，均提供 `match()`、`version()`、`mobile()`、`stat()`、`trend()` 方法。

## 功能

- 全局中间件自动采集，无需改动业务控制器
- 访问明细 + 按日聚合双层统计，支持 PV、UV、移动端 PV
- 独立记录搜索来源关键字与外部链接（`spider_keyword`、`spider_source_link`），支持 UTF-8 / GBK 解码与自定义搜索引擎
- 支持多站点隔离（`site_id` 支持闭包动态解析）
- 支持路径白名单/黑名单、IP 忽略、请求方法过滤
- 可选反向 DNS + 正向解析校验蜘蛛真实性，防止伪造 UA
- 内置 `spider:check` 配置自检命令、`spider:clean` 历史数据清理命令

## 安装

```bash
composer require initearth/think-spider
```

复制配置文件：

```bash
cp vendor/initearth/think-spider/config/spider.php config/spider.php
```

导入数据表：

```bash
mysql -u root -p your_database < vendor/initearth/think-spider/database/spider.sql
```

详细步骤见 [安装与部署](docs/guide/installation.md)，完整说明请访问 [在线文档](https://initearth.github.io/think-spider/)。

## 快速使用

```php
use Initearth\ThinkSpider\Facade\Spider;

$today = Spider::stat();
$baidu = Spider::get('baidu')->stat();
$trend = Spider::get('google')->trend(30);
$keywords = Spider::keywords();    // 搜索来源关键字 Top 20
$links = Spider::sourceLinks();    // 来源外部链接 Top 20
```

## 目录结构

```text
config/spider.php                 配置文件
database/spider.sql               数据表结构
docs/                             VitePress 文档站源码
src/Service.php                   服务注册
src/SpiderManager.php             蜘蛛识别与统计入口
src/Facade/Spider.php             Facade
src/Middleware/SpiderRecord.php   采集中间件
src/Spider/AbstractSpider.php     蜘蛛抽象类
src/Spider/Concerns/QueryStat.php 统计查询
src/Spider/Baidu.php              百度蜘蛛
src/Spider/Google.php             Google 蜘蛛
src/Spider/Sogou.php              搜狗蜘蛛
src/Spider/Bing.php               Bing 蜘蛛
src/Spider/Shenma.php             神马蜘蛛
src/Spider/Toutiao.php            头条蜘蛛
src/Spider/Qihoo.php              360 蜘蛛
src/Spider/Yandex.php             Yandex 蜘蛛
src/Model/SpiderVisit.php         访问明细模型
src/Model/SpiderStat.php          日统计模型
src/Model/SpiderKeyword.php       来源关键字模型
src/Model/SpiderSourceLink.php    来源外部链接模型
src/Support/Recorder.php          写入与聚合
src/Support/SourceRecorder.php    来源关键字与外部链接写入
src/Support/RefererParser.php     Referer 解析
src/Support/Verifier.php          真实性校验
src/Command/Check.php             配置自检命令
src/Command/Clean.php             数据清理命令
```

## License

MIT

## ThinkPHP-PanGu - 盘古ThinkPHP开源索引!
面向 ThinkPHP 的开源工程索引：组件、框架、服务与发布工具，按能力组织，持续整理。
仓库地址：**<https://github.com/initearth/ThinkPHP-PanGu/>**
在线站点：**<https://initearth.github.io/ThinkPHP-PanGu/>**