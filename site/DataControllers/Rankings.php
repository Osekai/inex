<?php

namespace Site\DataControllers;

use App\Rankings as RankingData;
use Tirian\API\API;
use Tirian\API\DataController;

// /api/rankings/..., get is used by other sites
class Rankings extends DataController
{
    #[API(method: 'GET|POST', path: 'get', route: ['cors' => ['*']])]
    function Get()
    {
        $offset = max(0, (int)($_REQUEST["offset"] ?? 0));
        return RankingData::GetRanking($_REQUEST["type"] ?? "", $_REQUEST["options"] ?? [], 50, $offset);
    }

    // open to everyone, logged in or not
    #[API(path: 'add', route: ['sameOrigin', 'rateLimit' => [10, 600]])]
    function Add()
    {
        return RankingData::AddUser($_POST["id"] ?? "");
    }
}
