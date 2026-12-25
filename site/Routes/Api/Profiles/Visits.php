<?php

namespace Site\Routes\Api\Profiles;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class Visits extends ApiRoutes
{
    #[API(path: '{id}/record', route: ['sameOrigin', 'csrf'])]
    function RecordVisit($id)
    {
        return DataControllers\Profiles\Visits::Record($id);
    }

    #[API(method: 'GET', path: 'most')]
    function MostVisited()
    {
        return DataControllers\Profiles\Visits::MostVisited(10, $_GET['days'] ?? null);
    }

    #[API(method: 'GET', path: 'recent')]
    function RecentlyVisited()
    {
        return DataControllers\Profiles\Visits::RecentlyVisited(10);
    }
}
