<?php

use Site\DataControllers\Users;
use App\Osu\Api;
use Tirian\Config\FrameworkConfig;
use Tirian\Database\Connection;
use Tirian\Frontend\View;
use Tirian\Plugins\Session\Session;

// log in as anyone, only in dev. /dev/login?id=2
if (!FrameworkConfig::IsDev()) {
    return 404;
}

$id = (int)($_GET["id"] ?? 0);
$user = Api::User($id);
if ($user === null) {
    echo "osu! doesn't know user " . $id . ", or OAUTH_CLIENT_ID and OAUTH_CLIENT_SECRET aren't set";
    return;
}

// so they get the first time experience again
if (isset($_GET["fresh"])) {
    Connection::execOperation("DELETE FROM System_Users WHERE User_ID = ?", "i", [$user["id"]]);
    Connection::execOperation("DELETE FROM Rankings_Users WHERE ID = ?", "i", [$user["id"]]);
}

Users::Register($user["id"], $user["username"]);
Session::Login($user["id"]);
View::Redirect(Session::ReturnPath("/"));
