---
layout: home

hero:
  name: think-spider
  text: ThinkPHP 8 搜索引擎蜘蛛统计
  tagline: 零侵入自动识别并记录搜索引擎蜘蛛访问，按引擎、日期、站点多维统计 PV、UV 与移动端访问量。
  actions:
    - theme: brand
      text: 快速开始
      link: /guide/getting-started
    - theme: alt
      text: 安装与部署
      link: /guide/installation

features:
  - title: 零侵入采集
    details: 全局中间件自动识别蜘蛛并记录访问，无需改动任何业务控制器。
  - title: 8 大搜索引擎
    details: 内置百度、Google、搜狗、Bing、神马、头条、360、Yandex 识别规则，支持追加自定义 UA 正则。
  - title: 双层统计
    details: 访问明细与按日聚合表并行，提供单日统计、近 90 天趋势、PV、UV、移动端 PV。
  - title: 多站点隔离
    details: site_id 支持固定值或闭包动态解析，按站点筛选数据，满足多域名场景。
  - title: 精细过滤
    details: 支持路径白名单 / 黑名单（* 通配）、IP 忽略、请求方法过滤与单引擎开关。
  - title: 真实性校验与运维命令
    details: 可选反向 DNS + 正向解析防伪造 UA；内置 spider:check 自检与 spider:clean 清理命令。
  - title: 来源关键字与外部链接
    details: 独立记录搜索来源关键字与来源外部链接，支持 UTF-8 / GBK 解码、自定义搜索引擎与手动上报。
---

## 三步接入

```bash
# 1. 安装组件
composer require initearth/think-spider

# 2. 复制配置
cp vendor/initearth/think-spider/config/spider.php config/spider.php

# 3. 导入数据表并自检
mysql -u root -p your_database < vendor/initearth/think-spider/database/spider.sql
php think spider:check
```

## 一行读取统计

```php
use Initearth\ThinkSpider\Facade\Spider;

$today = Spider::stat();                    // 今日全部引擎统计
$baidu = Spider::get('baidu')->stat();      // 百度蜘蛛今日统计
$trend = Spider::trend(30);                 // 近 30 天全部引擎趋势
$keywords = Spider::keywords();             // 今日搜索来源关键字 Top 20
$links = Spider::sourceLinks();             // 今日来源外部链接 Top 20
```

详细用法请阅读 [快速开始](/guide/getting-started)、[统计 API](/guide/api) 与 [来源关键字与外部链接](/guide/source-tracking)。
