# 数据表结构

建表语句位于 `database/spider.sql`，使用 MySQL 5.7+ / 8.0、InnoDB 引擎、`utf8mb4` 字符集。模型会自动追加项目 `config/database.php` 中配置的 `prefix`。

## `spider_visit` 访问明细表

| 字段 | 类型 | 说明 |
| --- | --- | --- |
| `id` | bigint unsigned | 主键 |
| `site_id` | int unsigned | 站点 ID，多站点隔离 |
| `spider` | varchar(32) | 蜘蛛标识：`baidu`、`google`、`sogou`、`bing`、`shenma`、`toutiao`、`360`、`yandex` |
| `spider_name` | varchar(50) | 蜘蛛名称 |
| `version` | varchar(20) | 蜘蛛版本号 |
| `mobile` | tinyint(1) | 是否移动端：0 否，1 是 |
| `user_agent` | varchar(1000) | User-Agent |
| `ip` | varchar(45) | 访问 IP，兼容 IPv6 |
| `ip_hash` | char(32) | IP 的 MD5，用于 UV 去重 |
| `url` | varchar(1000) | 完整访问 URL |
| `path` | varchar(255) | 访问路径，不含域名与查询参数 |
| `host` | varchar(255) | 访问域名 |
| `referer` | varchar(1000) | 来源地址 |
| `method` | varchar(10) | 请求方法 |
| `status_code` | smallint unsigned | HTTP 响应状态码 |
| `visit_date` | date | 访问日期 |
| `visit_hour` | tinyint unsigned | 访问小时，0–23 |
| `verified` | tinyint(1) | 真实性校验：0 未通过，1 通过 |
| `created_at` | datetime | 创建时间 |

索引：

| 索引名 | 字段 | 用途 |
| --- | --- | --- |
| `idx_spider_date` | `(spider, visit_date)` | 按引擎按日查询 |
| `idx_site_date` | `(site_id, visit_date)` | 多站点按日查询 |
| `idx_date_ip` | `(visit_date, ip_hash)` | UV 去重 |
| `idx_date_path` | `(visit_date, path(191))` | 按路径查询 |

## `spider_stat` 日统计表

| 字段 | 类型 | 说明 |
| --- | --- | --- |
| `id` | bigint unsigned | 主键 |
| `site_id` | int unsigned | 站点 ID |
| `spider` | varchar(32) | 蜘蛛标识 |
| `stat_date` | date | 统计日期 |
| `pv` | int unsigned | 当日访问量 |
| `uv` | int unsigned | 当日独立 IP 数 |
| `mobile_pv` | int unsigned | 当日移动端访问量 |
| `first_visit_at` | datetime | 当日首次访问时间 |
| `last_visit_at` | datetime | 当日最后访问时间 |
| `created_at` | datetime | 创建时间 |
| `updated_at` | datetime | 更新时间 |

索引：

- 唯一索引 `uk_site_spider_date (site_id, spider, stat_date)`：保证每个站点、每个引擎、每天只有一条统计记录。
- 普通索引 `idx_stat_date (stat_date)`：按日期查询与清理。

## 表前缀与自定义表名

若项目表前缀为 `tp_`，请把 SQL 中的表名改为 `tp_spider_visit`、`tp_spider_stat`，并在 `config/spider.php` 中保持**不含前缀**的配置：

```php
'tables' => [
    'visit' => 'spider_visit',
    'stat'  => 'spider_stat',
],
```

如需自定义表名，需同步修改 `database/spider.sql` 与 `tables` 配置。

## 常用查询

```sql
-- 今日各引擎访问量
SELECT spider, spider_name, COUNT(*) AS pv, COUNT(DISTINCT ip_hash) AS uv
FROM spider_visit
WHERE visit_date = CURDATE()
GROUP BY spider, spider_name;

-- 最近 7 天日统计
SELECT stat_date, SUM(pv) AS pv, SUM(uv) AS uv, SUM(mobile_pv) AS mobile_pv
FROM spider_stat
WHERE stat_date >= CURDATE() - INTERVAL 6 DAY
GROUP BY stat_date
ORDER BY stat_date;

-- 查看未通过真实性校验的访问
SELECT id, spider, ip, user_agent, visit_date
FROM spider_visit
WHERE verified = 0
ORDER BY id DESC
LIMIT 50;
```
