# 快速开始

`initearth/think-spider` 是面向 ThinkPHP 8 的搜索引擎蜘蛛访问统计组件。安装后由服务自动注册全局中间件，无需改动业务代码即可采集并统计百度、Google、搜狗、Bing、神马、头条、360、Yandex 等主流搜索引擎蜘蛛的访问。

## 环境要求

| 项目 | 要求 |
| --- | --- |
| PHP | >= 8.3 |
| ThinkPHP | ^8.1 |
| 数据库 | MySQL 5.7+ / 8.0 |
| PHP 扩展 | `mbstring`（字段截断）；DNS 函数用于真实性校验 |

## 安装

```bash
composer require initearth/think-spider
```

组件通过 `extra.think.services` 自动注册 `Initearth\ThinkSpider\Service`，无需修改 `config/app.php`。

## 初始化

复制配置文件到项目：

```bash
cp vendor/initearth/think-spider/config/spider.php config/spider.php
```

导入数据表：

```bash
mysql -u root -p your_database < vendor/initearth/think-spider/database/spider.sql
```

> 如果项目使用了表前缀（如 `tp_`），请先调整 SQL 中的表名。详见 [安装与部署](./installation.md#表前缀说明)。

## 验证部署

```bash
php think spider:check
```

该命令会输出配置状态、引擎规则数量、四张数据表（`spider_visit`、`spider_stat`、`spider_keyword`、`spider_source_link`）的可访问性与今日统计。

模拟一次百度蜘蛛访问：

```bash
curl -A "Mozilla/5.0 (compatible; Baiduspider/2.0; +http://www.baidu.com/search/spider.html)" https://www.example.com/
```

然后查询数据库：

```sql
SELECT * FROM spider_visit ORDER BY id DESC LIMIT 10;
SELECT * FROM spider_stat WHERE stat_date = CURDATE();
SELECT * FROM spider_keyword ORDER BY id DESC LIMIT 10;
SELECT * FROM spider_source_link ORDER BY id DESC LIMIT 10;
```

正常情况下 `spider_visit` 新增一条 `spider = baidu` 的记录，`spider_stat` 当日 `pv` 加 1。若请求携带了外部 Referer，会同步写入 `spider_source_link`；能解析出搜索关键字时还会写入 `spider_keyword`。

## 读取统计

```php
use Initearth\ThinkSpider\Facade\Spider;

// 今日全部引擎统计
$today = Spider::stat();

// 指定日期、指定站点
$day = Spider::stat('2026-11-06', 1);

// 单个引擎今日统计与近 7 天趋势
$baidu = Spider::get('baidu')->stat();
$baiduTrend = Spider::get('baidu')->trend(7);

// 全部引擎近 30 天趋势
$trend = Spider::trend(30);
```

`Spider::stat()` 返回示例：

```php
[
    'date'  => '2026-11-07',
    'total' => ['pv' => 128, 'uv' => 96, 'mobile_pv' => 32],
    'spiders' => [
        'baidu' => [
            'spider' => 'baidu',
            'name'   => '百度蜘蛛',
            'date'   => '2026-11-07',
            'pv'     => 60,
            'uv'     => 45,
            'mobile_pv' => 12,
        ],
        // ...
    ],
]
```

更多调用方式与返回结构见 [统计 API](./api.md)。

## 目录结构

```text
config/spider.php                 配置文件
database/spider.sql               数据表结构
src/Service.php                   服务注册
src/SpiderManager.php             蜘蛛识别与统计入口
src/Facade/Spider.php             Facade
src/Middleware/SpiderRecord.php   采集中间件
src/Spider/AbstractSpider.php     蜘蛛抽象类
src/Spider/Concerns/QueryStat.php 统计查询
src/Spider/{Baidu,Google,Sogou,Bing,Shenma,Toutiao,Qihoo,Yandex}.php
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
