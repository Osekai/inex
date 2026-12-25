<?php

namespace Site\Routes\Api\Profiles;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class Search extends ApiRoutes
{
    #[API(method: 'GET', path: '', route: ['cors' => ['*']])]
    function Search()
    {
        return DataControllers\Profiles\Search::Run($_GET['query'] ?? '');
    }
}
