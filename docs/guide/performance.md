# 性能与容量

## 采集链路开销

中间件 `SpiderRecord` 只对命中蜘蛛 UA 的请求执行数据库写入，普通用户请求仅做一次 User-Agent 正则匹配。

写入流程：

1. 执行业务控制器获得响应后才写库，不阻塞业务响应生成。
2. 写入异常被捕获吞掉；仅 `debug = true` 时记录到应用日志，避免统计故障影响线上业务。
3. `log_visit = true` 时写入 1 条明细，随后查询当日同 `(spider, site_id, ip_hash)` 记录数判断是否为新增 UV，再以 `inc()` 原子自增更新日统计。
4. 首次写入日统计使用 `create()`，并发冲突时捕获异常并回退为 `inc()` 更新，依靠唯一索引 `uk_site_spider_date` 保证一致性。
5. 若 `source.enable = true` 且 Referer 为非空外部来源，解析关键字与外部链接并分别写入 `spider_keyword`、`spider_source_link`；解析与写入异常被单独捕获，不影响访问明细与业务响应。

## 容量估算

- `spider_visit`：每行约 1–3 KB（取决于 URL、UA、Referer 长度），随蜘蛛抓取量线性增长。例如每天 1 万次蜘蛛访问、保留 90 天约 90 万行、1–3 GB。
- `spider_stat`：每天每站点每引擎最多 1 行，8 个引擎、单站点 90 天仅 720 行，可长期保留。
- `spider_keyword` / `spider_source_link`：仅对携带外部 Referer 的蜘蛛访问写入，通常远小于明细表量级；同样随 `spider:clean` 按日期清理。

## 优化建议

- 高并发站点可关闭明细记录，只维护日统计：

```php
'log_visit' => false,
'stat_daily' => true,
```

::: warning 关闭明细的影响
`log_visit = false` 后无法计算 UV（`unique_uv` 依赖明细表去重），`uv` 恒为 0，`verified` 真实性校验也不会执行。
:::

- 按访问量定期清理明细：高流量站点保留 30–90 天，配合 `spider:clean` 与定时任务，见 [命令行工具](./commands.md)。
- 未开启真实性校验时不会触发任何 DNS 查询；开启时结果按 `verify.cache_ttl` 缓存，建议不低于 86400 秒。
- 生产环境建议开启 OPcache，并确保四张表使用 InnoDB 引擎。
- 若不需要来源关键字与外部链接分析，可设置 `'source' => ['enable' => false]` 关闭解析与写入。
- 可将统计表放到独立数据库连接，通过 `connection` 配置隔离主库写入压力：

```php
'connection' => 'spider',
```

- 对 `spider_visit` 按 `visit_date` 做定期归档或分区（MySQL 5.7+ 可自行按 RANGE 分区），可进一步降低清理成本。
