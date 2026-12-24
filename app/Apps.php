<?php

namespace App;

use Tirian\Routing;

class Apps
{
    // the apps in the navbar, by url
    const ALL = [
        "/medals" => "medals",
        "/badges" => "badges",
        "/rankings" => "rankings",
        "/profiles" => "profiles",
        "/archive" => "archive",
    ];

    static function Icon($app, $active)
    {
        $folder = "app";
        if ($active) {
            $folder = "app-fill";
        }
        return "/img/branding/" . $folder . "/" . $app . ".svg";
    }

    static function IsActive($url)
    {
        return Routing::$path == $url || str_starts_with((string)Routing::$path, $url . "/");
    }
}
