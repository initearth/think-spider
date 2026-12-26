# 命令行工具

组件在控制台模式下自动注册两条命令，无需手动配置。

## `spider:check` 配置自检

```bash
php think spider:check
```

输出内容包括：

- 统计总开关、自动中间件、记录明细、日统计、UV 去重、真实性校验、来源解析的开启状态
- 数据库连接名与四张数据表名称
- 8 个引擎的启用状态、UA 规则数量、移动端规则数量
- `spider_visit`、`spider_stat`、`spider_keyword`、`spider_source_link` 的可访问性及记录总数
- 今日统计汇总（PV、UV、移动 PV）与关键字 / 来源链接 Top 5

典型输出：

```text
统计总开关：开启
自动中间件：开启
记录明细：开启
日统计：开启
UV去重：开启
真实性校验：关闭
来源解析：开启
数据库连接：默认连接
明细表：spider_visit
统计表：spider_stat
关键字表：spider_keyword
来源链接表：spider_source_link

蜘蛛规则：
  baidu    百度蜘蛛     启用  规则 2 条  移动规则 1 条
  google   Google蜘蛛  启用  规则 2 条  移动规则 2 条
  ...

spider_visit：正常，共 1234 条
spider_stat：正常，共 128 条
spider_keyword：正常，共 45 条
spider_source_link：正常，共 78 条

今日统计：PV 128，UV 96，移动PV 32
今日关键字 Top5：thinkphp(5)、蜘蛛统计(3)
今日来源链接 Top5：www.baidu.com(4)、example.org(2)
```

如果数据表报错，请先执行 `database/spider.sql` 并检查表前缀与 `tables` 配置。

## `spider:clean` 清理历史数据

删除指定天数之前的四张表数据：

```bash
# 使用 config/spider.php 中 clean.keep_days（默认 90 天）
php think spider:clean

# 指定保留 30 天
php think spider:clean --days=30
```

`--days` 会被限制为至少 1 天。清理边界为 `date('Y-m-d', strtotime('-' . $days . ' days'))`，删除 `visit_date < before` 的明细、来源关键字与来源外部链接，以及 `stat_date < before` 的日统计。

命令输出：

```text
think-spider: 已清理 2026-09-28 之前的数据，访问明细 45678 条，日统计 320 条，来源关键字 86 条，来源链接 142 条
```

## 定时任务

Linux / macOS（crontab，每天凌晨 3 点执行，保留 90 天）：

```text
0 3 * * * cd /www/wwwroot/your-project && php think spider:clean --days=90 > /dev/null 2>&1
```

Windows 计划任务：程序填 `php.exe` 路径，参数填 `think spider:clean --days=90`，起始位置填项目根目录。

::: tip 保留策略建议
访问明细表随访问量增长较快，高流量站点建议保留 30–90 天；日统计表每天每站点每引擎最多一条记录，数据量很小，可以长期保留（通过配置无法单独关闭日统计清理，如需长期保留可将明细导出归档后再清理）。
:::
