<?php

namespace Site\Routes\Api\Archive\Admin;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class Featured extends ApiRoutes
{
    #[API(method: 'GET', path: '', route: ['permission' => ['archive.admin.featured']])]
    function GetAll()
    {
        return DataControllers\Archive\Featured::GetAll();
    }

    #[API(path: 'create', route: ['permission' => ['archive.admin.featured'], 'sameOrigin', 'csrf'])]
    function Create()
    {
        return DataControllers\Archive\Featured::Create([
            "Version_ID" => $_POST['version'] ?? '',
            "Description" => $_POST['description'] ?? '',
            "End_Date" => $_POST['end_date'] ?? '',
        ]);
    }

    #[API(path: '{id}/delete', route: ['permission' => ['archive.admin.featured'], 'sameOrigin', 'csrf'])]
    function Delete($id)
    {
        return DataControllers\Archive\Featured::Delete($id);
    }
}
