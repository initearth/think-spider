# 常见问题

## 统计不到蜘蛛访问

按顺序排查：

1. 执行 `php think spider:check`，确认总开关、自动中间件、数据表均正常。
2. 确认请求确实经过 ThinkPHP，未被 CDN、Nginx 静态缓存、页面缓存或静态化拦截。
3. 确认 `only_paths` / `ignore_paths` / `record_methods` / `ignore_ips` 没有过滤掉目标请求。
4. 确认 UA 中包含对应蜘蛛关键字，必要时通过 `spiders.{key}.extra_patterns` 追加规则。
5. 若开启了 `verify.enable` 且 `verify.discard_unverified = true`，可能是校验未通过而被丢弃；先改为 `false` 观察 `verified` 字段。

## UV 一直为 0

检查 `log_visit` 与 `unique_uv` 是否都为 `true`。UV 依赖明细表中 `(spider, site_id, visit_date, ip_hash)` 的去重结果，关闭明细记录后 UV 恒为 0。

## 表不存在或字段错误

确认已执行 `database/spider.sql`。如果项目有表前缀（如 `tp_`），SQL 中的表名需带上前缀，而 `config/spider.php` 的 `tables` 配置填写**不含前缀**的表名。修改后执行 `php think spider:check` 复核。

## 同一访问被记录多次

检查是否同时启用了自动中间件和 `app/middleware.php` 手动注册，二者只能保留一个。另外，部分 CDN 或页面缓存的回源重试也会产生真实多次请求，可结合 `spider_visit` 的 `visit_hour`、`ip`、`path` 判断。

## 想临时停止统计

把 `enable` 设为 `false`，无需卸载中间件；生产环境修改配置后记得重载 PHP-FPM 或重启 Web 服务（OPcache）。

## 多站点下统计数据串了

`stat()` 与 `trend()` 的 `$siteId` 默认为 `null`（不限制站点）。多站点项目查询时应显式传入站点 ID，例如 `Spider::stat('', 1)`。同时确认 `site_id` 闭包能正确从请求中解析出站点。

## 蜘蛛识别顺序与自定义规则

`SpiderManager::detect()` 按固定顺序遍历已启用引擎，命中第一个即返回。追加 `extra_patterns` 时注意不要与其他引擎的默认 UA 规则产生冲突。正则必须带定界符，例如 `'/MyBot/i'`。

## 为什么 `total.uv` 大于实际独立 IP 数

`total.uv` 是各引擎 UV 之和，同一 IP 访问多个引擎时会在每个引擎各计 1 次 UV。如需全站独立 IP 数，请直接对 `spider_visit` 按日期做 `COUNT(DISTINCT ip_hash)` 查询。

## `spider_keyword` 或 `spider_source_link` 没有数据

1. 执行 `php think spider:check`，确认两张来源表已创建且 `来源解析` 为「开启」。
2. 搜索引擎蜘蛛抓取时通常不携带 Referer，因此无外链来源时这两张表不会自动产生记录；可通过 `Spider::recordKeyword()` 与 `Spider::recordSourceLink()` 手动上报。
3. 站内 Referer 会被自动忽略；若目标站与来源站属于同一主域（含子域），同样不会记录。
4. 若旧项目未重新执行 `database/spider.sql`，会缺少这两张表，重新执行即可（使用 `CREATE TABLE IF NOT EXISTS`，不影响原有数据）。

## 组件运行出错会影响业务吗

不会。`SpiderRecord` 先将请求交给业务控制器获得响应，再在 `try/catch` 中执行记录；任何写入异常都会被捕获，仅在 `debug = true` 时写入应用日志。

## 如何贡献或反馈

项目地址：<https://github.com/initearth/think-spider>，欢迎提交 Issue 与 Pull Request。
