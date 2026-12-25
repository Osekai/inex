<?php

namespace Site\Routes\Api;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;
use Tirian\API\Response;
use Tirian\Plugins\Session\Session;

// /api/medals/..., the ones with cors are used by other sites
class Medals extends ApiRoutes
{
    #[API(method: 'GET|POST', path: 'get_all', route: ['cors' => ['*']])]
    function GetAll()
    {
        return DataControllers\Medals::GetAll();
    }

    #[API(method: 'GET|POST', path: 'user/{id}', route: ['cors' => ['*']])]
    function OfUser($id)
    {
        return DataControllers\Medals::GetFor((int)$id);
    }

    #[API(path: 'suggestions')]
    function Suggestions()
    {
        if (!Session::LoggedIn()) {
            return new Response(false, "Log in to get medal recommendations!");
        }
        return DataControllers\Medals::Suggestions(Session::UserID());
    }

    #[API(path: '{id}/save', route: ['permission' => ['medal.edit'], 'sameOrigin', 'csrf'])]
    function Save($id)
    {
        return DataControllers\Medals::Edit((int)$id, $_POST);
    }

    #[API(method: 'GET|POST', path: '{id}/extra', route: ['cors' => ['*']])]
    function Extra($id)
    {
        return new Response(true, "Success", [
            "Graphs" => ["Adoption" => DataControllers\Medals::Adoption((int)$id)],
            "Owners" => DataControllers\Medals::Owners((int)$id),
        ]);
    }

    #[API(method: 'GET|POST', path: '{id}/extra/owners', route: ['cors' => ['*']])]
    function Owners($id)
    {
        return new Response(true, "Success", DataControllers\Medals::Owners((int)$id, (int)($_REQUEST["page"] ?? 0)));
    }
}
