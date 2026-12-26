<?php

namespace Initearth\ThinkSpider\Support;

use Initearth\ThinkSpider\Model\SpiderKeyword;
use Initearth\ThinkSpider\Model\SpiderSourceLink;

class SourceRecorder
{
    protected array $config;

    protected RefererParser $parser;

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->parser = new RefererParser((array) ($config['source'] ?? []));
    }

    public function parser(): RefererParser
    {
        return $this->parser;
    }

    /**
     * 从 Referer 自动记录搜索来源关键字与外部链接
     */
    public function record(
        string $referer,
        string $currentHost,
        string $targetUrl,
        int $siteId,
        string $spider,
        int $visitId = 0,
        string $date = ''
    ): void {
        if (!(bool) ($this->config['source']['enable'] ?? true)) {
            return;
        }

        $parsed = $this->parser->parse($referer, $currentHost);

        if ($parsed['source_url'] === '') {
            return;
        }

        $date = $date !== '' ? $date : date('Y-m-d');

        $this->recordSourceLink(
            $parsed['source_url'],
            $targetUrl,
            $parsed['source_type'],
            $spider,
            $siteId,
            $visitId,
            $date
        );

        if ($this->limit($parsed['keyword'], $this->maxKeywordLength()) !== '') {
            $this->recordKeyword(
                $parsed['keyword'],
                $parsed['source_url'],
                $parsed['search_engine'],
                $spider,
                $siteId,
                $visitId,
                $date
            );
        }
    }

    public function recordKeyword(
        string $keyword,
        string $sourceUrl = '',
        string $searchEngine = '',
        string $spider = '',
        int $siteId = 0,
        int $visitId = 0,
        string $date = ''
    ): ?SpiderKeyword {
        if (!(bool) ($this->config['source']['enable'] ?? true)) {
            return null;
        }

        $keyword = $this->limit(trim($keyword), $this->maxKeywordLength());

        if ($keyword === '') {
            return null;
        }

        return SpiderKeyword::create([
            'site_id'       => $siteId,
            'visit_id'      => $visitId,
            'spider'        => $this->limit($spider, 32),
            'search_engine' => $this->limit($searchEngine, 32),
            'keyword'       => $keyword,
            'keyword_hash'  => md5($keyword),
            'source_url'    => $this->limit($sourceUrl, $this->maxUrlLength()),
            'visit_date'    => $date !== '' ? $date : date('Y-m-d'),
        ]);
    }

    public function recordSourceLink(
        string $sourceUrl,
        string $targetUrl = '',
        string $sourceType = 'external',
        string $spider = '',
        int $siteId = 0,
        int $visitId = 0,
        string $date = ''
    ): ?SpiderSourceLink {
        if (!(bool) ($this->config['source']['enable'] ?? true)) {
            return null;
        }

        $sourceUrl = trim($sourceUrl);

        if ($sourceUrl === '') {
            return null;
        }

        $parts = parse_url($sourceUrl);
        $host = is_array($parts) ? (string) ($parts['host'] ?? '') : '';

        return SpiderSourceLink::create([
            'site_id'     => $siteId,
            'visit_id'    => $visitId,
            'spider'      => $this->limit($spider, 32),
            'source_url'  => $this->limit($sourceUrl, $this->maxUrlLength()),
            'url_hash'    => md5($sourceUrl),
            'source_host' => $this->limit(strtolower($host), 255),
            'source_type' => in_array($sourceType, ['search', 'external'], true) ? $sourceType : 'external',
            'target_url'  => $this->limit($targetUrl, $this->maxUrlLength()),
            'visit_date'  => $date !== '' ? $date : date('Y-m-d'),
        ]);
    }

    /**
     * 按日期统计搜索来源关键字 Top N
     */
    public function keywords(string $date = '', ?int $siteId = null, int $limit = 20): array
    {
        $date = $date !== '' ? $date : date('Y-m-d');
        $limit = max(1, min($limit, 100));

        $rows = SpiderKeyword::where('visit_date', $date)
            ->when($siteId !== null, function ($query) use ($siteId) {
                $query->where('site_id', $siteId);
            })
            ->field('keyword, search_engine, COUNT(*) AS num')
            ->group('keyword_hash, keyword, search_engine')
            ->order('num', 'desc')
            ->limit($limit)
            ->select();

        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'keyword'       => (string) $row->getData('keyword'),
                'search_engine' => (string) $row->getData('search_engine'),
                'count'         => (int) $row->getData('num'),
            ];
        }

        return [
            'date'  => $date,
            'items' => $items,
        ];
    }

    /**
     * 按日期统计来源外部链接 Top N
     */
    public function sourceLinks(string $date = '', ?int $siteId = null, int $limit = 20): array
    {
        $date = $date !== '' ? $date : date('Y-m-d');
        $limit = max(1, min($limit, 100));

        $rows = SpiderSourceLink::where('visit_date', $date)
            ->when($siteId !== null, function ($query) use ($siteId) {
                $query->where('site_id', $siteId);
            })
            ->field('MIN(source_url) AS source_url, source_host, source_type, COUNT(*) AS num')
            ->group('url_hash, source_host, source_type')
            ->order('num', 'desc')
            ->limit($limit)
            ->select();

        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'source_url'  => (string) $row->getData('source_url'),
                'source_host' => (string) $row->getData('source_host'),
                'source_type' => (string) $row->getData('source_type'),
                'count'       => (int) $row->getData('num'),
            ];
        }

        return [
            'date'  => $date,
            'items' => $items,
        ];
    }

    protected function maxUrlLength(): int
    {
        $length = (int) ($this->config['source']['max_url_length'] ?? 1000);

        return $length > 0 ? min($length, 1000) : 1000;
    }

    protected function maxKeywordLength(): int
    {
        $length = (int) ($this->config['source']['max_keyword_length'] ?? 255);

        return $length > 0 ? min($length, 255) : 255;
    }

    protected function limit(string $value, int $length): string
    {
        if ($length <= 0) {
            return '';
        }

        return mb_substr($value, 0, $length);
    }
}
