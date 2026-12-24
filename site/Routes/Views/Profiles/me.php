<?php

use Tirian\Frontend\View;
use Tirian\Plugins\Session\Session;

if (!Session::LoggedIn()) {
    View::Redirect("/login");
}
View::Redirect("/profiles/" . Session::UserID());
