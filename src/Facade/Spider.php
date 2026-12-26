<?php

namespace Initearth\ThinkSpider\Facade;

use think\Facade;
use Initearth\ThinkSpider\SpiderManager;

/**
 * @method static bool enabled()
 * @method static bool debug()
 * @method static array all()
 * @method static array spiders()
 * @method static \Initearth\ThinkSpider\Spider\AbstractSpider|null get(string $key)
 * @method static \Initearth\ThinkSpider\Spider\AbstractSpider|null detect(string $userAgent)
 * @method static bool isSpider(string $userAgent)
 * @method static bool shouldRecord(\think\Request $request)
 * @method static \Initearth\ThinkSpider\Model\SpiderVisit|null record(\think\Request $request, \Initearth\ThinkSpider\Spider\AbstractSpider $spider, ?\think\Response $response = null)
 * @method static array stat(string $date = '', ?int $siteId = null)
 * @method static array trend(int $days = 7, ?int $siteId = null)
 * @method static array parseReferer(string $referer, string $currentHost = '')
 * @method static array keywords(string $date = '', ?int $siteId = null, int $limit = 20)
 * @method static array sourceLinks(string $date = '', ?int $siteId = null, int $limit = 20)
 * @method static \Initearth\ThinkSpider\Model\SpiderKeyword|null recordKeyword(string $keyword, string $sourceUrl = '', string $searchEngine = '', ?int $siteId = null)
 * @method static \Initearth\ThinkSpider\Model\SpiderSourceLink|null recordSourceLink(string $sourceUrl, string $targetUrl = '', string $sourceType = 'external', ?int $siteId = null)
 *
 * @see \Initearth\ThinkSpider\SpiderManager
 */
class Spider extends Facade
{
    protected static function getFacadeClass(): string
    {
        return SpiderManager::class;
    }
}