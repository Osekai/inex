<?php

namespace Site\Routes\Api\Medals;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class BeatmapPacks extends ApiRoutes
{
    public static $path = "medals";

    #[API(method: 'GET|POST', path: '{id}/packs', route: ['cors' => ['*']])]
    function Packs($id)
    {
        return DataControllers\Medals\BeatmapPacks::GetFor((int)$id);
    }
}
