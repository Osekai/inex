<?php

namespace Site\Routes\Api\Archive;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class Mirrors extends ApiRoutes
{
    public static $path = "archive";

    #[API(path: 'mirrors/{id}/delete', route: ['permission' => ['archive.admin.version.edit'], 'sameOrigin', 'csrf'])]
    function Delete($id)
    {
        return DataControllers\Archive\Mirrors::Delete($id);
    }

    #[API(path: '{id}/mirrors/add', route: ['permission' => ['archive.admin.version.edit'], 'sameOrigin', 'csrf'])]
    function Add($id)
    {
        return DataControllers\Archive\Mirrors::Create([
            "Version_ID" => $id,
            "Name" => $_POST['name'] ?? '',
            "URL" => $_POST['url'] ?? '',
        ]);
    }
}
