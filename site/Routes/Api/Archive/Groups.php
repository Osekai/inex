<?php

namespace Site\Routes\Api\Archive;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class Groups extends ApiRoutes
{
    #[API(method: 'GET', path: '', route: ['cors' => ['*']])]
    function GetAll()
    {
        return DataControllers\Archive\Groups::GetAll();
    }
}
