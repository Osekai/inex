<?php

namespace Site\Routes\Api\Profiles;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class Banners extends ApiRoutes
{
    public static $path = "profiles";

    #[API(method: 'GET|POST', path: '{id}/banners/all')]
    function AllBanners($id)
    {
        return DataControllers\Profiles\Banners::GetFor($id);
    }

    #[API(path: 'banners/create', route: ['sameOrigin', 'csrf'])]
    function CreateBanner()
    {
        return DataControllers\Profiles\Banners::Create(["Theme_Key" => $_POST['theme'] ?? '']);
    }

    #[API(path: 'banners/{id}/save', route: ['sameOrigin', 'csrf'])]
    function SaveBanner($id)
    {
        return DataControllers\Profiles\Banners::Edit($id, json_decode($_POST['data'] ?? '', true));
    }

    #[API(path: 'banners/{id}/delete', route: ['sameOrigin', 'csrf'])]
    function DeleteBanner($id)
    {
        return DataControllers\Profiles\Banners::Delete($id);
    }
}
