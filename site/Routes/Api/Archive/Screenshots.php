<?php

namespace Site\Routes\Api\Archive;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class Screenshots extends ApiRoutes
{
    public static $path = "archive";

    #[API(method: 'GET', path: 'screenshots/gamescreens')]
    function GameScreens()
    {
        return DataControllers\Archive\Screenshots::GameScreens();
    }

    #[API(path: 'screenshots/{id}/edit', route: ['permission' => ['archive.admin.version.screenshots'], 'sameOrigin', 'csrf'])]
    function Edit($id)
    {
        return DataControllers\Archive\Screenshots::Edit($id, ["Game_Screen" => $_POST['game_screen'] ?? '']);
    }

    #[API(path: 'screenshots/{id}/delete', route: ['permission' => ['archive.admin.version.screenshots'], 'sameOrigin', 'csrf'])]
    function Delete($id)
    {
        return DataControllers\Archive\Screenshots::Delete($id);
    }

    #[API(path: '{id}/screenshots/add', route: ['permission' => ['archive.admin.version.screenshots'], 'sameOrigin', 'csrf'])]
    function Add($id)
    {
        return DataControllers\Archive\Screenshots::Create([
            "Version_ID" => $id,
            "File" => $_FILES['file'] ?? null,
            "Game_Screen" => $_POST['game_screen'] ?? '',
        ]);
    }

    #[API(path: '{id}/screenshots/reorder', route: ['permission' => ['archive.admin.version.screenshots'], 'sameOrigin', 'csrf'])]
    function Reorder($id)
    {
        return DataControllers\Archive\Screenshots::Reorder($id, json_decode($_POST['ids'] ?? '', true));
    }
}
