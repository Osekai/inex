<?php

namespace Site\Routes\Api\Profiles;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;

class Bio extends ApiRoutes
{
    #[API(path: '', route: ['sameOrigin', 'csrf'])]
    function SetBio()
    {
        return DataControllers\Profiles\Bio::Set($_POST['bio'] ?? '');
    }
}
