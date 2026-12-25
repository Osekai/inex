<?php

namespace Site\DataControllers;

use App\Osu\Api;
use App\Scripts26;
use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Debug\Timings;
use Tirian\Plugins\Memcache\Memcache;
use Tirian\Plugins\Session\Session;

// everyone who's ever logged in
class Users extends DataController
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
            self::$current = self::Fetch(Session::UserID());
            $timing->Finish();
        }
        return self::$current;
    }

    static function Get($id)
    {
        return new Response(true, "", self::Fetch($id));
    }

    private static function Fetch($id)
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

    // called by OauthLogin, returns the id to log in as
    static function OnLogin($user)
    {
        self::Register($user["id"], $user["username"]);
        return $user["id"];
    }

    // names change, so it's saved on every login
    static function Register($id, $username)
    {
        $rows = Connection::execSelect("SELECT User_ID FROM System_Users WHERE User_ID = ? AND Joined_Date IS NOT NULL", "i", [$id]);
        if (count($rows) > 0) {
            Connection::execOperation("UPDATE System_Users SET Name = ? WHERE User_ID = ?", "si", [$username, $id]);
            return;
        }

        Connection::execOperation("REPLACE INTO System_Users (User_ID, Name, Joined_Date) VALUES (?, ?, NOW())", "is", [$id, $username]);
        Scripts26::AddUser($id);
    }

    static function Names($ids)
    {
        if (count($ids) == 0) {
            return [];
        }
        $placeholders = implode(", ", array_fill(0, count($ids), "?"));
        $rows = Connection::execSelect("SELECT `User_ID`, `Name` FROM `System_Users` WHERE `User_ID` IN ($placeholders)",
            str_repeat("i", count($ids)), array_values($ids));

        $names = [];
        foreach ($rows as $row) {
            $names[$row['User_ID']] = $row['Name'];
        }
        return $names;
    }

    static function ScrubUser($userId)
    {
        Connection::execOperation("DELETE FROM System_Users WHERE User_ID = ?", "i", [$userId]);
    }
}
