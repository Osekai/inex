<?php

namespace Site\Routes\Api\Profiles;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class Timeline extends ApiRoutes
{
    #[API(path: 'add', route: ['sameOrigin', 'csrf'])]
    function AddTimeline()
    {
        return DataControllers\Profiles\Timeline::Create([
            "Date" => $_POST['date'] ?? '',
            "Note" => $_POST['note'] ?? '',
            "Mode" => $_POST['mode'] ?? '',
        ]);
    }

    #[API(path: '{id}/edit', route: ['sameOrigin', 'csrf'])]
    function EditTimeline($id)
    {
        return DataControllers\Profiles\Timeline::Edit($id, [
            "Date" => $_POST['date'] ?? '',
            "Note" => $_POST['note'] ?? '',
        ]);
    }

    #[API(path: '{id}/delete', route: ['sameOrigin', 'csrf'])]
    function DeleteTimeline($id)
    {
        return DataControllers\Profiles\Timeline::Delete($id);
    }
}
