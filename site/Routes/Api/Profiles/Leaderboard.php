<?php

namespace Site\Routes\Api\Profiles;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class Leaderboard extends ApiRoutes
{
    #[API(method: 'GET', path: '', route: ['cors' => ['*']])]
    function Leaderboard()
    {
        return DataControllers\Profiles\Leaderboard::Get($_GET['mode'] ?? '', $_GET['type'] ?? 'pp');
    }
}
