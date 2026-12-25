<?php

namespace Site\Routes\Api\Archive;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

// /api/archive/..., the ones with cors are used by other sites
class Versions extends ApiRoutes
{
    public static $path = "archive";

    #[API(method: 'GET', path: 'all', route: ['cors' => ['*']])]
    function GetAll()
    {
        return DataControllers\Archive\Versions::GetAll();
    }

    #[API(path: 'create', route: ['permission' => ['archive.admin.version.create'], 'sameOrigin', 'csrf'])]
    function Create()
    {
        return DataControllers\Archive\Versions::Create($_POST);
    }

    #[API(path: '{id}/edit', route: ['permission' => ['archive.admin.version.edit'], 'sameOrigin', 'csrf'])]
    function Edit($id)
    {
        return DataControllers\Archive\Versions::Edit($id, $_POST);
    }

    // which sections they can change is checked in there
    #[API(path: '{id}/save', route: ['requireLogin', 'sameOrigin', 'csrf'])]
    function Save($id)
    {
        return DataControllers\Archive\Versions::Save($id, json_decode($_POST['changes'] ?? '', true));
    }

    #[API(path: '{id}/changelog', route: ['permission' => ['archive.admin.version.edit'], 'sameOrigin', 'csrf'])]
    function Changelog($id)
    {
        return DataControllers\Archive\Versions::EditChangelog($id, $_POST);
    }

    #[API(path: '{id}/upload/start', route: ['permission' => ['archive.admin.version.upload'], 'sameOrigin', 'csrf'])]
    function StartUpload($id)
    {
        return DataControllers\Archive\Versions::StartUpload($id, $_POST['name'] ?? null);
    }

    #[API(path: '{id}/upload/finish', route: ['permission' => ['archive.admin.version.upload'], 'sameOrigin', 'csrf'])]
    function FinishUpload($id)
    {
        return DataControllers\Archive\Versions::FinishUpload($id);
    }

    #[API(path: '{id}/publish', route: ['permission' => ['archive.admin.version.publish'], 'sameOrigin', 'csrf'])]
    function Publish($id)
    {
        return DataControllers\Archive\Versions::Publish($id, $_POST['published'] ?? 0);
    }

    #[API(path: '{id}/delete', route: ['permission' => ['archive.admin.version.delete'], 'sameOrigin', 'csrf'])]
    function Delete($id)
    {
        return DataControllers\Archive\Versions::Delete($id);
    }

    // anyone, it's only a counter
    #[API(path: '{id}/record/{type}', route: ['sameOrigin', 'rateLimit' => [60, 60]])]
    function Record($id, $type)
    {
        return DataControllers\Archive\Versions::Record($id, $type);
    }

    #[API(method: 'GET', path: '{id}', route: ['cors' => ['*']])]
    function Get($id)
    {
        return DataControllers\Archive\Versions::Get($id);
    }
}
