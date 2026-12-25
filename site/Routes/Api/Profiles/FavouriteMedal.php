<?php

namespace Site\Routes\Api\Profiles;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class FavouriteMedal extends ApiRoutes
{
    public static $path = "profiles/favourite-medal";

    #[API(path: '', route: ['sameOrigin', 'csrf'])]
    function SetFavouriteMedal()
    {
        return DataControllers\Profiles\FavouriteMedal::Set($_POST['medal'] ?? '');
    }
}
