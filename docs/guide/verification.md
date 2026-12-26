# 真实性校验

仅靠 User-Agent 无法阻止伪造的蜘蛛请求。组件提供可选的反向 DNS + 正向解析校验，用于识别伪造 UA。

## 开启校验

默认关闭，因为反向 DNS 会增加请求耗时。建议仅在遇到伪造 UA 困扰时开启：

```php
// config/spider.php
'verify' => [
    'enable' => true,
    'cache_ttl' => 86400,
    'check_forward' => true,
    'discard_unverified' => false,
],
```

## 校验流程

1. 检查来访 IP 是否为公网 IP（`FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE`）；私网与保留地址直接判定失败。
2. 用 `think\facade\Cache` 查询缓存键 `think_spider_verify_{md5(spider|ip)}`，命中则直接返回缓存结果。
3. 对 IP 执行 `gethostbyaddr()` 反向 DNS 解析。
4. 检查主机名是否等于或以 `.` + 配置后缀结尾，例如 `.baidu.com`、`.googlebot.com`。
5. 若启用 `check_forward`，再对主机名做正向解析，确认解析结果包含来访 IP（IPv4 用 `gethostbynamel`，IPv6 用 `dns_get_record(..., DNS_AAAA)`）。
6. 将布尔结果按 `cache_ttl` 写入缓存。

## 默认主机名后缀

| 引擎 | 允许的主机名后缀 |
| --- | --- |
| `baidu` | `baidu.com`、`baidu.jp` |
| `google` | `googlebot.com`、`google.com` |
| `sogou` | `sogou.com` |
| `bing` | `search.msn.com`、`msn.com`、`bing.com` |
| `shenma` | `sm.cn`、`uc.cn`、`ucweb.com` |
| `toutiao` | `bytedance.com`、`bytespider.com` |
| `360` | `360.cn`、`so.com` |
| `yandex` | `yandex.com`、`yandex.ru`、`yandex.net` |

可在 `verify.hosts` 中按引擎覆盖或追加：

```php
'verify' => [
    'hosts' => [
        'baidu' => ['baidu.com', 'baidu.jp', 'baidu.com.cn'],
    ],
],
```

## 校验结果处理

- `discard_unverified = false`（推荐先用此配置观察）：仍然记录访问，`spider_visit.verified = 0`，便于统计伪造来源并定期清理。
- `discard_unverified = true`：校验失败时直接丢弃，不写明细、不更新日统计。

未开启校验时，记录的 `verified` 默认为 `1`。

## 注意事项

- 反向 DNS 会增加请求耗时，务必保持 `cache_ttl`（默认 86400 秒）开启，并确保项目缓存驱动可用。
- 部分国内 CDN 或代理会改写来源 IP，需确保 `request()->ip()` 能获取真实客户端 IP（如正确配置 `app_proxy` / 可信代理）。
- 神马、头条、360 的反向解析记录并不稳定，开启后可能误判正常蜘蛛；建议先以 `discard_unverified = false` 观察 `verified` 字段一段时间，再决定是否丢弃。
- 校验失败但未丢弃的记录可通过 SQL 定期清理：

```sql
DELETE FROM spider_visit WHERE verified = 0 AND visit_date < CURDATE() - INTERVAL 7 DAY;
```
