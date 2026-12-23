<?php

namespace Site\DataControllers;

use App\Home\Donations;
use Tirian\API\API;
use Tirian\API\DataController;

// /api/admin/...
class Admin extends DataController
{
    #[API(method: 'GET', path: 'donations', route: ['permission' => ['donations.admin']])]
    function Donations()
    {
        return Donations::GetAll();
    }

    #[API(method: 'GET', path: 'donations/lookup/{id}', route: ['permission' => ['donations.admin']])]
    function LookupDonator($id)
    {
        return Donations::Lookup($id);
    }

    #[API(path: 'donations/create', route: ['permission' => ['donations.admin'], 'sameOrigin', 'csrf'])]
    function CreateDonation()
    {
        return Donations::Create($_POST['user_id'] ?? '', $_POST['amount'] ?? '', $_POST['currency'] ?? '', $_POST['date'] ?? '', $_POST['name_fallback'] ?? '', $_POST['note'] ?? '');
    }

    #[API(path: 'donations/{id}/delete', route: ['permission' => ['donations.admin'], 'sameOrigin', 'csrf'])]
    function DeleteDonation($id)
    {
        return Donations::Delete($id);
    }
}
