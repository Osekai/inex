<?php

namespace Site\Routes\Api;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

// /api/rankings/..., get is used by other sites
class Rankings extends ApiRoutes
{
    #[API(method: 'GET|POST', path: 'get', route: ['cors' => ['*']])]
    function Get()
    {
        $offset = max(0, (int)($_REQUEST["offset"] ?? 0));
        return DataControllers\Rankings::Get($_REQUEST["type"] ?? "", $_REQUEST["options"] ?? [], 50, $offset);
    }

    // open to everyone, logged in or not
    #[API(path: 'add', route: ['sameOrigin', 'rateLimit' => [10, 600]])]
    function Add()
    {
        return DataControllers\Rankings::AddUser($_POST["id"] ?? "");
    }
}
