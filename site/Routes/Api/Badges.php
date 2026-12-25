<?php

namespace Site\Routes\Api;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

// /api/badges/..., used by other sites too
class Badges extends ApiRoutes
{
    #[API(method: 'GET|POST', path: 'get_all', route: ['cors' => ['*']])]
    function GetAll()
    {
        return DataControllers\Badges::GetAll();
    }
}
