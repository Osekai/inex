<?php

namespace Site\DataControllers\Profiles;

use Site\DataControllers\Profiles;
use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Permissions;
use Tirian\Plugins\Session\Session;

class FavouriteMedal extends DataController
{
    // medal id or null
    public static function Get($userId)
    {
        $row = Connection::execSelect("SELECT Favourite_Medal FROM Profiles_Data WHERE User_ID = ?", "i", [$userId]);
        if (count($row) == 0) return new Response(true, "Success", null);
        return new Response(true, "Success", $row[0]['Favourite_Medal']);
    }

    public static function Set($medalId): Response
    {
        if (!Session::LoggedIn()) return new Response(false, "Not logged in");
        if (!Permissions::Has("profiles.favourite.edit", true)) return new Response(false, "You can't do that");
        $userId = Session::UserID();

        if (!is_numeric($medalId)) return new Response(false, "Invalid medal");

        // has to be one they actually have
        $user = Profiles::Get($userId)->content['User'];
        $obtained = false;
        foreach ($user['user_achievements'] as $achievement) {
            if ($achievement['achievement_id'] == $medalId) {
                $obtained = true;
            }
        }
        if (!$obtained) return new Response(false, "You don't have that medal");

        Connection::execOperation("INSERT INTO Profiles_Data (User_ID, Favourite_Medal) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE Favourite_Medal = VALUES(Favourite_Medal)", "ii", [$userId, $medalId]);

        return new Response(true, "Success", (int)$medalId);
    }
}
