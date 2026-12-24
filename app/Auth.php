<?php

namespace App;

use Tirian\Database\Connection;

class Auth
{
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

    static function ScrubUser($userId)
    {
        Connection::execOperation("DELETE FROM System_Users WHERE User_ID = ?", "i", [$userId]);
    }
}
