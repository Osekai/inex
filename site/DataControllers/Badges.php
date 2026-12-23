<?php

namespace Site\DataControllers;

use App\Badges as BadgeData;
use Tirian\API\API;
use Tirian\API\DataController;
use Tirian\API\Response;

// /api/badges/..., used by other sites too
class Badges extends DataController
{
    #[API(method: 'GET|POST', path: 'get_all', route: ['cors' => ['*']])]
    function GetAll()
    {
        return new Response(true, "ok", BadgeData::All());
    }
}
