<?php

namespace Site\Routes\Api\Archive;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class Submissions extends ApiRoutes
{
    public static $path = "archive";

    #[API(method: 'GET', path: 'admin/submissions', route: ['permission' => ['archive.admin.submissions']])]
    function GetAll()
    {
        return DataControllers\Archive\Submissions::GetAll();
    }

    #[API(path: 'admin/submissions/{id}/status', route: ['permission' => ['archive.admin.submissions'], 'sameOrigin', 'csrf'])]
    function SetStatus($id)
    {
        return DataControllers\Archive\Submissions::SetStatus($id, $_POST['status'] ?? '');
    }

    #[API(path: 'submit', route: ['requireLogin', 'sameOrigin', 'csrf', 'permission' => ['archive.submit', 'unlessBlocked']])]
    function Submit()
    {
        return DataControllers\Archive\Submissions::Create([
            "Title" => $_POST['title'] ?? '',
            "Description" => $_POST['description'] ?? '',
            "Link" => $_POST['link'] ?? '',
        ]);
    }
}
