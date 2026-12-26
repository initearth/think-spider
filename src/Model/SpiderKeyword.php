<?php

namespace Initearth\ThinkSpider\Model;

use think\Model;

class SpiderKeyword extends Model
{
    protected $name = 'spider_keyword';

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

        $this->name = (string) ($config['tables']['keyword'] ?? 'spider_keyword');

        if (!empty($config['connection'])) {
            $this->connection = (string) $config['connection'];
        }
    }
}
