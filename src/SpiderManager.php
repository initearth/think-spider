<?php

namespace Initearth\ThinkSpider;

use think\Request;
use think\Response;
use Initearth\ThinkSpider\Model\SpiderKeyword;
use Initearth\ThinkSpider\Model\SpiderSourceLink;
use Initearth\ThinkSpider\Model\SpiderVisit;
use Initearth\ThinkSpider\Spider\AbstractSpider;
use Initearth\ThinkSpider\Spider\Baidu;
use Initearth\ThinkSpider\Spider\Bing;
use Initearth\ThinkSpider\Spider\Google;
use Initearth\ThinkSpider\Spider\Qihoo;
use Initearth\ThinkSpider\Spider\Shenma;
use Initearth\ThinkSpider\Spider\Sogou;
use Initearth\ThinkSpider\Spider\Toutiao;
use Initearth\ThinkSpider\Spider\Yandex;
use Initearth\ThinkSpider\Support\Recorder;
use Initearth\ThinkSpider\Support\SourceRecorder;

class SpiderManager
{
    public const SPIDERS = [
        'baidu'   => Baidu::class,
        'google'  => Google::class,
        'sogou'   => Sogou::class,
        'bing'    => Bing::class,
        'shenma'  => Shenma::class,
        'toutiao' => Toutiao::class,
        '360'     => Qihoo::class,
        'yandex'  => Yandex::class,
    ];

    protected array $config;

    protected Recorder $recorder;

    protected SourceRecorder $sourceRecorder;

    protected ?array $instances = null;

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->recorder = new Recorder($config);
        $this->sourceRecorder = new SourceRecorder($config);
    }

    public function enabled(): bool
    {
        return (bool) ($this->config['enable'] ?? true);
    }

    public function debug(): bool
    {
        return (bool) ($this->config['debug'] ?? false);
    }

    public function all(): array
    {
        if ($this->instances !== null) {
            return $this->instances;
        }

        $this->instances = [];

        foreach (self::SPIDERS as $key => $class) {
            $this->instances[$key] = new $class((array) ($this->config['spiders'][$key] ?? []));
        }

        return $this->instances;
    }

    public function spiders(): array
    {
        $enabled = [];

        foreach ($this->all() as $key => $spider) {
            if ($spider->enabled()) {
                $enabled[$key] = $spider;
            }
        }

        return $enabled;
    }

    public function get(string $key): ?AbstractSpider
    {
        return $this->spiders()[$key] ?? null;
    }

    public function detect(string $userAgent): ?AbstractSpider
    {
        if (!$this->enabled() || $userAgent === '') {
            return null;
        }

        foreach ($this->spiders() as $spider) {
            if ($spider->match($userAgent)) {
                return $spider;
            }
        }

        return null;
    }

    public function isSpider(string $userAgent): bool
    {
        return $this->detect($userAgent) !== null;
    }

    public function shouldRecord(Request $request): bool
    {
        if (!$this->enabled()) {
            return false;
        }

        $methods = array_map('strtoupper', (array) ($this->config['record_methods'] ?? []));

        if ($methods !== [] && !in_array(strtoupper((string) $request->method()), $methods, true)) {
            return false;
        }

        $path = '/' . ltrim((string) $request->pathinfo(), '/');
        $only = (array) ($this->config['only_paths'] ?? []);

        if ($only !== [] && !$this->matchPath($path, $only)) {
            return false;
        }

        if ($this->matchPath($path, (array) ($this->config['ignore_paths'] ?? []))) {
            return false;
        }

        if (in_array((string) $request->ip(), (array) ($this->config['ignore_ips'] ?? []), true)) {
            return false;
        }

        return true;
    }

    public function record(Request $request, AbstractSpider $spider, ?Response $response = null): ?SpiderVisit
    {
        if (!$this->shouldRecord($request)) {
            return null;
        }

        return $this->recorder->record($request, $spider, $response);
    }

    public function stat(string $date = '', ?int $siteId = null): array
    {
        $date = $date !== '' ? $date : date('Y-m-d');
        $spiders = [];
        $total = ['pv' => 0, 'uv' => 0, 'mobile_pv' => 0];

        foreach ($this->spiders() as $key => $spider) {
            $item = $spider->stat($date, $siteId);
            $spiders[$key] = $item;

            $total['pv'] += $item['pv'];
            $total['uv'] += $item['uv'];
            $total['mobile_pv'] += $item['mobile_pv'];
        }

        return [
            'date'    => $date,
            'total'   => $total,
            'spiders' => $spiders,
        ];
    }

    public function trend(int $days = 7, ?int $siteId = null): array
    {
        $days = max(1, min($days, 90));
        $spiders = [];

        foreach ($this->spiders() as $key => $spider) {
            $spiders[$key] = $spider->trend($days, $siteId);
        }

        return [
            'days'    => $days,
            'spiders' => $spiders,
        ];
    }

    /**
     * 解析 Referer 中的搜索来源关键字与外部链接
     */
    public function parseReferer(string $referer, string $currentHost = ''): array
    {
        return $this->sourceRecorder->parser()->parse($referer, $currentHost);
    }

    /**
     * 指定日期的搜索来源关键字 Top N
     */
    public function keywords(string $date = '', ?int $siteId = null, int $limit = 20): array
    {
        return $this->sourceRecorder->keywords($date, $siteId, $limit);
    }

    /**
     * 指定日期的来源外部链接 Top N
     */
    public function sourceLinks(string $date = '', ?int $siteId = null, int $limit = 20): array
    {
        return $this->sourceRecorder->sourceLinks($date, $siteId, $limit);
    }

    /**
     * 手动写入一条搜索来源关键字记录
     */
    public function recordKeyword(
        string $keyword,
        string $sourceUrl = '',
        string $searchEngine = '',
        ?int $siteId = null
    ): ?SpiderKeyword {
        return $this->sourceRecorder->recordKeyword($keyword, $sourceUrl, $searchEngine, '', (int) ($siteId ?? 0));
    }

    /**
     * 手动写入一条来源外部链接记录
     */
    public function recordSourceLink(
        string $sourceUrl,
        string $targetUrl = '',
        string $sourceType = 'external',
        ?int $siteId = null
    ): ?SpiderSourceLink {
        return $this->sourceRecorder->recordSourceLink($sourceUrl, $targetUrl, $sourceType, '', (int) ($siteId ?? 0));
    }

    protected function matchPath(string $path, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            $pattern = '/' . ltrim((string) $pattern, '/');
            $regex = '#^' . str_replace('\*', '.*', preg_quote($pattern, '#')) . '$#i';

            if (preg_match($regex, $path) === 1) {
                return true;
            }
        }

        return false;
    }
}