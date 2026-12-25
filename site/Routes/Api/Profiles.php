<?php

namespace Site\Routes\Api;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class Profiles extends ApiRoutes
{
    // the card you get when hovering a link to someone
    #[API(method: 'GET|POST', path: 'quick/{id}')]
    function Quick($id)
    {
        return DataControllers\Profiles::GetSmall($id);
    }

    // other sites use these two
    #[API(method: 'GET|POST', path: '{id}/{gamemode}', route: ['cors' => ['*']])]
    function Get($id, $gamemode)
    {
        return DataControllers\Profiles::Get($id, $gamemode);
    }

    #[API(method: 'GET|POST', path: '{id}', route: ['cors' => ['*']])]
    function GetDefault($id)
    {
        return DataControllers\Profiles::Get($id, $_REQUEST['gamemode'] ?? "");
    }
}
