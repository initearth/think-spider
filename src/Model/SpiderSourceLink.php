<?php

namespace Initearth\ThinkSpider\Model;

use think\Model;

class SpiderSourceLink extends Model
{
    protected $name = 'spider_source_link';

    protected $connection = '';

    protected $autoWriteTimestamp = 'datetime';

    protected $createTime = 'created_at';

    protected $updateTime = false;

    protected $type = [
        'site_id'  => 'integer',
        'visit_id' => 'integer',
    ];

    protected function initialize(): void
    {
        parent::initialize();

        $config = (array) config('spider', []);

        $this->name = (string) ($config['tables']['source_link'] ?? 'spider_source_link');

        if (!empty($config['connection'])) {
            $this->connection = (string) $config['connection'];
        }
    }
}
