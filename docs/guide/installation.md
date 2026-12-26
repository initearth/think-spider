# 安装与部署

## 1. 环境要求

| 项目 | 要求 |
| --- | --- |
| PHP | >= 8.3 |
| ThinkPHP | ^8.1 |
| 数据库 | MySQL 5.7+ / 8.0 |
| PHP 扩展 | `mbstring`（字段截断）、`curl` 非必需、DNS 函数用于真实性校验 |

## 2. 安装组件

在 ThinkPHP 项目根目录执行：

```bash
composer require initearth/think-spider
```

本地开发时可先在 `composer.json` 中增加 path 仓库：

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../think-spider"
        }
    ]
}
```

然后执行 `composer require initearth/think-spider:@dev`。

组件通过 `extra.think.services` 自动注册 `Initearth\ThinkSpider\Service`，无需手动修改 `config/app.php`。

## 3. 复制配置文件

组件不会自动覆盖项目配置，需要手动复制。

Linux / macOS：

```bash
cp vendor/initearth/think-spider/config/spider.php config/spider.php
```

Windows：

```bat
copy vendor\initearth\think-spider\config\spider.php config\spider.php
```

配置文件内所有参数均有中文说明，按需修改即可。没有复制时会使用组件内置默认值，且配置采用递归合并：项目配置只需填写要覆盖的键。

## 4. 创建数据表

方式一：命令行导入

```bash
mysql -u root -p your_database < vendor/initearth/think-spider/database/spider.sql
```

方式二：使用 Navicat、phpMyAdmin 等工具执行 `database/spider.sql` 中的语句。

完整字段定义见 [数据表结构](./database.md)。

### 表前缀说明

模型会自动使用项目 `config/database.php` 中配置的 `prefix`。如果项目表前缀为 `tp_`，执行 SQL 前需把 `spider_visit`、`spider_stat`、`spider_keyword`、`spider_source_link` 分别加上 `tp_` 前缀。

`config/spider.php` 中的 `tables` 配置填写**不含前缀**的表名：

```php
'tables' => [
    'visit'       => 'spider_visit',
    'stat'        => 'spider_stat',
    'keyword'     => 'spider_keyword',
    'source_link' => 'spider_source_link',
],
```

::: tip 已有项目升级
`database/spider.sql` 中四张表均使用 `CREATE TABLE IF NOT EXISTS`。已安装旧版的用户直接重新执行该 SQL 即可创建两张新增的来源表，原有访问明细与日统计不受影响；升级后执行 `php think spider:check` 确认新表状态。
:::

## 5. 中间件注册

默认 `auto_middleware` 为 `true`，组件会自动把 `SpiderRecord` 注册为全局中间件，无需额外操作。

如果关闭了自动注册：

```php
// config/spider.php
'auto_middleware' => false,
```

则需要在项目 `app/middleware.php` 中手动添加：

```php
<?php

return [
    \Initearth\ThinkSpider\Middleware\SpiderRecord::class,
];
```

::: warning 避免重复统计
自动注册与手动注册只能二选一，同时启用会导致同一请求重复写入。
:::

## 6. 验证部署

执行配置自检命令：

```bash
php think spider:check
```

命令会输出统计开关、来源解析状态、数据库连接、数据表名、每个引擎的启用状态与规则数量，并检查四张数据表是否可访问、输出今日统计与关键字 / 来源链接 Top 5。如果数据表报错，请先完成第 4 步。

模拟蜘蛛访问：

Linux / macOS：

```bash
curl -A "Mozilla/5.0 (compatible; Baiduspider/2.0; +http://www.baidu.com/search/spider.html)" https://www.example.com/
```

Windows PowerShell：

```powershell
curl.exe -A "Mozilla/5.0 (compatible; Baiduspider/2.0; +http://www.baidu.com/search/spider.html)" https://www.example.com/
```

查询数据库：

```sql
SELECT * FROM spider_visit ORDER BY id DESC LIMIT 10;
SELECT * FROM spider_stat WHERE stat_date = CURDATE();
```

正常情况下 `spider_visit` 会新增一条 `spider = baidu` 的记录，`spider_stat` 当日的 `pv` 增加 1。

::: tip 页面缓存的影响
如果项目开启了页面缓存、CDN 全站缓存或静态化，请求可能不经过 ThinkPHP 中间件，蜘蛛访问不会被统计。
:::

## 7. 配置生效核实

修改 `config/spider.php` 后执行：

```bash
php think spider:check
```

确认输出与修改一致。生产环境如启用了 OPcache，修改配置后需重载 PHP-FPM 或重启 Web 服务。

完整参数列表见 [配置项参考](./configuration.md)。
