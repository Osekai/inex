<?php

namespace Site\Routes\Api\Admin;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

// /api/admin/donations/...
class Donations extends ApiRoutes
{
    #[API(method: 'GET', path: '', route: ['permission' => ['donations.admin']])]
    function Donations()
    {
        return DataControllers\Donations::GetAll();
    }

    #[API(method: 'GET', path: 'lookup/{id}', route: ['permission' => ['donations.admin']])]
    function LookupDonator($id)
    {
        return DataControllers\Donations::Lookup($id);
    }

    #[API(path: 'create', route: ['permission' => ['donations.admin'], 'sameOrigin', 'csrf'])]
    function CreateDonation()
    {
        return DataControllers\Donations::Create([
            "User_ID" => $_POST['user_id'] ?? '',
            "Amount" => $_POST['amount'] ?? '',
            "Currency" => $_POST['currency'] ?? '',
            "Donated_At" => $_POST['date'] ?? '',
            "Name_Fallback" => $_POST['name_fallback'] ?? '',
            "Note" => $_POST['note'] ?? '',
        ]);
    }

    #[API(path: '{id}/delete', route: ['permission' => ['donations.admin'], 'sameOrigin', 'csrf'])]
    function DeleteDonation($id)
    {
        return DataControllers\Donations::Delete($id);
    }
}
