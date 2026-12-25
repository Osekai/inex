<?php

namespace Site\Routes\Api\Profiles;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class BannerThemes extends ApiRoutes
{
    public static $path = "profiles/banners/themes";

    #[API(method: 'GET|POST', path: '')]
    function BannerThemes()
    {
        return DataControllers\Profiles\BannerThemes::GetAll();
    }
}
