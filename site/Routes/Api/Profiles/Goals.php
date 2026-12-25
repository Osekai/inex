<?php

namespace Site\Routes\Api\Profiles;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class Goals extends ApiRoutes
{
    #[API(method: 'GET|POST', path: 'types')]
    function GoalTypes()
    {
        return DataControllers\Profiles\Goals::TypesPublic();
    }

    #[API(path: 'add', route: ['sameOrigin', 'csrf'])]
    function AddGoal()
    {
        return DataControllers\Profiles\Goals::Create([
            "Type" => $_POST['type'] ?? '',
            "Value" => $_POST['value'] ?? '',
            "Gamemode" => $_POST['gamemode'] ?? '',
        ]);
    }

    #[API(path: '{id}/delete', route: ['sameOrigin', 'csrf'])]
    function DeleteGoal($id)
    {
        return DataControllers\Profiles\Goals::Delete($id);
    }
}
