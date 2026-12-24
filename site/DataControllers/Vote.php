<?php

namespace Site\DataControllers;

use App\Votes;
use Tirian\API\API;
use Tirian\API\DataController;

// /api/vote/...
class Vote extends DataController
{
    #[API(path: '{table}/{id}', route: ['requireLogin', 'sameOrigin', 'csrf'])]
    function Toggle($table, $id)
    {
        return Votes::Toggle($table, $id);
    }

    static function ScrubUser($userId)
    {
        Votes::ScrubUser($userId);
    }
}
