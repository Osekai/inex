<?php

namespace App;

use Tirian\Plugins\Admin\AdminProvider;
use Tirian\Plugins\Roles\Roles;
use Tirian\Plugins\Session\Session;

class AdminAccess extends AdminProvider
{
    // moderators have *.* too, so a permission would let them in
    function CanAccess()
    {
        $userId = Session::UserID();
        if ($userId === null) {
            return false;
        }
        return Roles::UserHas($userId, "Developer") || Roles::UserHas($userId, "SuperAdmin");
    }
}
