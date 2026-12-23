<?php

namespace App;

use App\Osu\Api;
use Tirian\Database\Connection;
use Tirian\Debug\Timings;
use Tirian\Plugins\Memcache\Memcache;
use Tirian\Plugins\Session\Session;

class User
{
    private static $current = null;

    // the logged in user as osu! has them, null when logged out
    static function Current()
    {
        if (!Session::LoggedIn()) {
            return null;
        }
        if (self::$current === null) {
            $timing = new Timings("current user");
            self::$current = self::Get(Session::UserID());
            $timing->Finish();
        }
        return self::$current;
    }

    static function Get($id)
    {
        $user = Memcache::Layer("osekaiuser_" . $id, function () use ($id) {
            $data = Api::User($id);
            if ($data === null) {
                return null;
            }
            return [
                "id" => $data["id"],
                "username" => $data["username"],
                "avatar_url" => $data["avatar_url"],
                "cover_url" => $data["cover_url"] ?? "",
                "medals" => array_map("intval", array_column($data["user_achievements"] ?? [], "achievement_id")),
            ];
        }, 3600 * 6);
        if ($user !== null) {
            return $user;
        }

        // osu! is down, being logged in shouldn't depend on it
        $rows = Connection::execSelect("SELECT Name FROM Merged_Users WHERE User_ID = ? LIMIT 1", "i", [$id]);
        $medals = Connection::execSelect("SELECT Medal_ID FROM Rankings_Users_Medals WHERE User_ID = ?", "i", [$id]);
        return [
            "id" => $id,
            "username" => $rows[0]["Name"] ?? "",
            "avatar_url" => "https://a.ppy.sh/" . $id,
            "cover_url" => "",
            "medals" => array_column($medals, "Medal_ID"),
        ];
    }
}
