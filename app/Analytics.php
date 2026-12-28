<?php

namespace App;

use Site\DataControllers\Users;
use Tirian\Plugins\CycloneAnalytics\CycloneProvider;

// what the CycloneAnalytics plugin needs to know about osekai
class Analytics extends CycloneProvider
{
    function UserNames($ids)
    {
        return Users::Names($ids);
    }
}
