<?php

namespace Initearth\ThinkSpider\Support;

class RefererParser
{
    protected array $config;

    protected array $defaultEngines = [
        'baidu' => [
            'hosts'  => ['baidu.com', 'baidu.jp'],
            'params' => ['wd', 'word', 'kw', 'key'],
        ],
        'google' => [
            'hosts'  => ['google.com', 'google.com.hk', 'google.co.jp', 'google.co.uk', 'google.cn'],
            'params' => ['q', 'query'],
        ],
        'bing' => [
            'hosts'  => ['bing.com', 'bing.cn', 'msn.com'],
            'params' => ['q'],
        ],
        'sogou' => [
            'hosts'  => ['sogou.com'],
            'params' => ['query', 'q', 'keyword'],
        ],
        '360' => [
            'hosts'  => ['so.com', '360.cn', 'haosou.com'],
            'params' => ['q', 'query', 'wd'],
        ],
        'shenma' => [
            'hosts'  => ['sm.cn', 'yisou.com'],
            'params' => ['q', 'query', 'keyword'],
        ],
        'toutiao' => [
            'hosts'  => ['toutiao.com', 'bytedance.com'],
            'params' => ['keyword', 'q'],
        ],
        'yandex' => [
            'hosts'  => ['yandex.com', 'yandex.ru', 'yandex.net', 'ya.ru'],
            'params' => ['text', 'query'],
        ],
    ];

    protected array $defaultFallbackParams = ['q', 'query', 'wd', 'keyword', 'word', 'kw', 'k', 'text'];

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * 解析来源 Referer，返回来源关键字与外部链接信息
     */
    public function parse(string $referer, string $currentHost = ''): array
    {
        $referer = trim($referer);

        if ($referer === '') {
            return $this->emptyResult();
        }

        $parts = parse_url($referer);

        if (!is_array($parts) || empty($parts['host'])) {
            return $this->emptyResult();
        }

        $host = strtolower(rtrim((string) $parts['host'], '.'));
        $currentParts = $currentHost !== '' ? parse_url('http://' . trim($currentHost)) : false;
        $currentHost = is_array($currentParts) ? strtolower((string) ($currentParts['host'] ?? '')) : '';

        if ($currentHost !== '' && $this->isSameSite($host, $currentHost)) {
            return $this->emptyResult();
        }

        $query = [];
        if (isset($parts['query'])) {
            parse_str((string) $parts['query'], $query);
        }

        $engines = $this->engines();
        $engine = $this->detectEngine($host, $engines);
        $keyword = '';
        $sourceType = 'external';

        if ($engine !== '') {
            $sourceType = 'search';
            $keyword = $this->extractKeyword($query, (array) ($engines[$engine]['params'] ?? []));

            if ($keyword === '') {
                $keyword = $this->extractKeyword($query, $this->fallbackParams());
            }
        } else {
            $keyword = $this->extractKeyword($query, $this->fallbackParams());

            if ($keyword !== '') {
                $sourceType = 'search';
            }
        }

        return [
            'source_url'    => $referer,
            'source_host'   => $host,
            'source_type'   => $sourceType,
            'search_engine' => $engine,
            'keyword'       => $keyword,
        ];
    }

    public function engines(): array
    {
        $engines = $this->defaultEngines;

        foreach ((array) ($this->config['engines'] ?? []) as $key => $item) {
            if (is_array($item)) {
                $engines[$key] = [
                    'hosts'  => array_values((array) ($item['hosts'] ?? [])),
                    'params' => array_values((array) ($item['params'] ?? [])),
                ];
            }
        }

        return $engines;
    }

    protected function fallbackParams(): array
    {
        $params = (array) ($this->config['fallback_params'] ?? []);

        return $params !== [] ? $params : $this->defaultFallbackParams;
    }

    protected function detectEngine(string $host, array $engines): string
    {
        foreach ($engines as $key => $item) {
            foreach ((array) ($item['hosts'] ?? []) as $suffix) {
                $suffix = strtolower(ltrim((string) $suffix, '.'));

                if ($suffix !== '' && ($host === $suffix || str_ends_with($host, '.' . $suffix))) {
                    return (string) $key;
                }
            }
        }

        return '';
    }

    protected function extractKeyword(array $query, array $params): string
    {
        foreach ($params as $param) {
            $value = $query[$param] ?? null;

            if (!is_string($value)) {
                continue;
            }

            $keyword = $this->decode($value);

            if ($keyword !== '') {
                return $keyword;
            }
        }

        return '';
    }

    protected function decode(string $value): string
    {
        $value = trim(str_replace(["\0", "\r", "\n"], '', $value));

        if ($value === '') {
            return '';
        }

        if (!mb_check_encoding($value, 'UTF-8')) {
            $converted = @mb_convert_encoding($value, 'UTF-8', 'GBK');

            if (is_string($converted)) {
                $value = $converted;
            }
        }

        return $value;
    }

    protected function isSameSite(string $host, string $currentHost): bool
    {
        if ($host === '' || $currentHost === '') {
            return false;
        }

        return $host === $currentHost
            || str_ends_with($host, '.' . $currentHost)
            || str_ends_with($currentHost, '.' . $host);
    }

    protected function emptyResult(): array
    {
        return [
            'source_url'    => '',
            'source_host'   => '',
            'source_type'   => '',
            'search_engine' => '',
            'keyword'       => '',
        ];
    }
}
