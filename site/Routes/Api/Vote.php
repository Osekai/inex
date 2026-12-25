<?php

namespace Site\Routes\Api;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

// /api/vote/...
class Vote extends ApiRoutes
{
    #[API(path: '{table}/{id}', route: ['requireLogin', 'sameOrigin', 'csrf'])]
    function Toggle($table, $id)
    {
        return DataControllers\Votes::Toggle($table, $id);
    }
}
