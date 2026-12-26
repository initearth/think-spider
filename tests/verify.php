<?php

$base = dirname(__DIR__) . '/src/';

spl_autoload_register(function (string $class) use ($base): void {
    $prefix = 'Initearth\\ThinkSpider\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $file = $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

use Initearth\ThinkSpider\Spider\Baidu;
use Initearth\ThinkSpider\Spider\Bing;
use Initearth\ThinkSpider\Spider\Google;
use Initearth\ThinkSpider\Spider\Qihoo;
use Initearth\ThinkSpider\Spider\Shenma;
use Initearth\ThinkSpider\Spider\Sogou;
use Initearth\ThinkSpider\Spider\Toutiao;
use Initearth\ThinkSpider\Spider\Yandex;
use Initearth\ThinkSpider\Support\RefererParser;

$cases = [
    [
        'class'   => Baidu::class,
        'key'     => 'baidu',
        'ua'      => 'Mozilla/5.0 (compatible; Baiduspider/2.0; +http://www.baidu.com/search/spider.html)',
        'version' => '2.0',
        'mobile'  => false,
    ],
    [
        'class'   => Baidu::class,
        'key'     => 'baidu',
        'ua'      => 'Mozilla/5.0 (Linux; Android 10) AppleWebKit/537.36 (KHTML, like Gecko) Mobile Baiduspider',
        'version' => '',
        'mobile'  => true,
    ],
    [
        'class'   => Google::class,
        'key'     => 'google',
        'ua'      => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
        'version' => '2.1',
        'mobile'  => false,
    ],
    [
        'class'   => Sogou::class,
        'key'     => 'sogou',
        'ua'      => 'Sogou web spider/4.0(+http://www.sogou.com/docs/help/webmasters.htm#07)',
        'version' => '4.0',
        'mobile'  => false,
    ],
    [
        'class'   => Bing::class,
        'key'     => 'bing',
        'ua'      => 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
        'version' => '2.0',
        'mobile'  => false,
    ],
    [
        'class'   => Shenma::class,
        'key'     => 'shenma',
        'ua'      => 'Mozilla/5.0 (Linux; U; Android 9; zh-CN) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/72.0.3626.121 Mobile Safari/537.36 (compatible; YisouSpider; +http://www.yisou.com/)',
        'version' => '',
        'mobile'  => true,
    ],
    [
        'class'   => Toutiao::class,
        'key'     => 'toutiao',
        'ua'      => 'Mozilla/5.0 (Linux; Android 5.0) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/40.0.2214.89 Mobile Safari/537.36 (compatible; Bytespider; spider-feedback@bytedance.com)',
        'version' => '',
        'mobile'  => true,
    ],
    [
        'class'   => Toutiao::class,
        'key'     => 'toutiao',
        'ua'      => 'Mozilla/5.0 (compatible; ByteDanceMCP/1.0)',
        'version' => '1.0',
        'mobile'  => false,
    ],
    [
        'class'   => Qihoo::class,
        'key'     => '360',
        'ua'      => 'Mozilla/5.0 (compatible; 360Spider/1.0; +http://www.360.cn/)',
        'version' => '1.0',
        'mobile'  => false,
    ],
    [
        'class'   => Yandex::class,
        'key'     => 'yandex',
        'ua'      => 'Mozilla/5.0 (compatible; YandexBot/3.0; +http://yandex.com/bots)',
        'version' => '3.0',
        'mobile'  => false,
    ],
];

$failed = 0;
$total = 0;

foreach ($cases as $case) {
    $total++;

    $spider = new $case['class']([]);
    $matched = $spider->match($case['ua']) && $spider->key() === $case['key'];
    $version = $spider->version($case['ua']);
    $mobile = $spider->mobile($case['ua']);

    if (!$matched || $version !== $case['version'] || $mobile !== $case['mobile']) {
        $failed++;
        fwrite(STDERR, sprintf(
            "失败：%s UA=%s 匹配=%s 版本=%s(期望 %s) 移动=%s(期望 %s)\n",
            $case['class'],
            $case['ua'],
            $matched ? '是' : '否',
            $version,
            $case['version'],
            $mobile ? '是' : '否',
            $case['mobile'] ? '是' : '否'
        ));
    }
}

$total++;
$browser = new Baidu([]);

if ($browser->match('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36')) {
    $failed++;
    fwrite(STDERR, "失败：普通浏览器被识别为百度蜘蛛\n");
}

$refererCases = [
    [
        'label'   => '百度 UTF-8 关键字',
        'referer' => 'https://www.baidu.com/s?wd=thinkphp%20%E8%9C%98%E8%9B%9B&rn=10',
        'expect'  => ['search_engine' => 'baidu', 'keyword' => 'thinkphp 蜘蛛', 'source_type' => 'search', 'source_host' => 'www.baidu.com'],
    ],
    [
        'label'   => '百度 GBK 关键字',
        'referer' => 'https://www.baidu.com/s?wd=%D6%D0%CE%C4',
        'expect'  => ['search_engine' => 'baidu', 'keyword' => '中文'],
    ],
    [
        'label'   => 'Google 关键字',
        'referer' => 'https://www.google.com/search?q=thinkphp8+spider&num=10',
        'expect'  => ['search_engine' => 'google', 'keyword' => 'thinkphp8 spider', 'source_type' => 'search'],
    ],
    [
        'label'   => 'Bing 关键字',
        'referer' => 'https://www.bing.com/search?q=baiduspider',
        'expect'  => ['search_engine' => 'bing', 'keyword' => 'baiduspider'],
    ],
    [
        'label'   => '搜狗关键字',
        'referer' => 'https://www.sogou.com/web?query=%E8%9C%98%E8%9B%9B%E7%BB%9F%E8%AE%A1',
        'expect'  => ['search_engine' => 'sogou', 'keyword' => '蜘蛛统计'],
    ],
    [
        'label'   => '360 关键字',
        'referer' => 'https://www.so.com/s?q=think-spider',
        'expect'  => ['search_engine' => '360', 'keyword' => 'think-spider'],
    ],
    [
        'label'   => 'Yandex 关键字',
        'referer' => 'https://yandex.com/search/?text=thinkphp',
        'expect'  => ['search_engine' => 'yandex', 'keyword' => 'thinkphp'],
    ],
    [
        'label'   => '外部引荐链接',
        'referer' => 'https://example.org/blog/recommend',
        'expect'  => ['search_engine' => '', 'keyword' => '', 'source_type' => 'external', 'source_host' => 'example.org'],
    ],
    [
        'label'   => '站内来源忽略',
        'referer' => 'https://www.example.com/article/1',
        'host'    => 'www.example.com',
        'expect'  => ['source_url' => '', 'source_host' => '', 'keyword' => ''],
    ],
    [
        'label'   => '空来源',
        'referer' => '',
        'expect'  => ['source_url' => '', 'keyword' => ''],
    ],
    [
        'label'   => '自定义搜索引擎',
        'referer' => 'https://search.example.org/?s=custom',
        'config'  => [
            'engines' => ['mysearch' => ['hosts' => ['search.example.org'], 'params' => ['s']]],
            'fallback_params' => [],
        ],
        'expect'  => ['search_engine' => 'mysearch', 'keyword' => 'custom', 'source_type' => 'search'],
    ],
];

foreach ($refererCases as $case) {
    $total++;
    $parser = new RefererParser((array) ($case['config'] ?? []));
    $result = $parser->parse($case['referer'], (string) ($case['host'] ?? ''));
    $mismatch = [];

    foreach ($case['expect'] as $field => $expected) {
        if (($result[$field] ?? null) !== $expected) {
            $mismatch[] = sprintf('%s=%s(期望 %s)', $field, var_export($result[$field] ?? null, true), var_export($expected, true));
        }
    }

    if ($mismatch !== []) {
        $failed++;
        fwrite(STDERR, "失败：来源解析 [{$case['label']}] " . implode('，', $mismatch) . "\n");
    }
}

if ($failed > 0) {
    fwrite(STDERR, sprintf("%d/%d 项失败\n", $failed, $total));
    exit(1);
}

echo sprintf("%d/%d 项通过\n", $total, $total);