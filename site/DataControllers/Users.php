<?php

namespace Site\DataControllers;

use App\Auth;
use Tirian\API\DataController;

// everyone who's ever logged in, has no routes
class Users extends DataController
{
    static function ScrubUser($userId)
    {
        Auth::ScrubUser($userId);
    }
}
