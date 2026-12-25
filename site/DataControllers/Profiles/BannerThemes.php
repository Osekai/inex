<?php

namespace Site\DataControllers\Profiles;

use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;

class BannerThemes extends DataController
{
    public static function GetAll()
    {
        $data = Connection::execSimpleSelect("SELECT * FROM Profiles_Banners_Themes WHERE Hidden = 0");
        foreach ($data as &$d) {
            $d['Settings'] = json_decode($d['Settings'], true);
        }
        return new Response(true, "ok", $data);
    }

    static function Get($key)
    {
        $theme = Connection::execSelect("SELECT * FROM Profiles_Banners_Themes WHERE `Key` = ? AND Hidden = 0", "s", [$key]);
        if (count($theme) == 0) return new Response(false, "invalid_theme_key");
        $theme = $theme[0];
        $theme['Settings'] = json_decode($theme['Settings'], true);
        return new Response(true, "ok", $theme);
    }
}
