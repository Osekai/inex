<?php

namespace Site\DataControllers;

use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Debug\Timings;

class Badges extends DataController
{
    static function GetAll()
    {
        $badges = Connection::execSimpleSelect("
            SELECT Badges_Data.*,
                JSON_ARRAYAGG(
                    DISTINCT JSON_OBJECT(
                        'User_ID', Badges_Users.User_ID,
                        'Date_Awarded', Badges_Users.Date_Awarded,
                        'Username', Rankings_Users.Name,
                        'Country_Code', Rankings_Users.Country_Code
                    )
                ) AS Users,
                MIN(Badges_Users.Date_Awarded) AS First_Date_Awarded,
                Badges_Users.Description AS Description
            FROM Badges_Data
            INNER JOIN Badges_Users ON Badges_Data.ID = Badges_Users.Badge_ID
            LEFT JOIN Rankings_Users ON Rankings_Users.ID = Badges_Users.User_ID
            WHERE COALESCE(Rankings_Users.Is_Restricted, 0) = 0
            GROUP BY Badges_Data.ID
            ORDER BY First_Date_Awarded DESC
        ");

        $timing = new Timings("decode badge users");
        foreach ($badges as $index => $badge) {
            $badges[$index]["Users"] = json_decode($badge["Users"], true);
            $badges[$index]["Name"] = str_replace(" ", "_", $badge["Name"]);
            $badges[$index]["RealName"] = basename($badge["Image_URL"]);
        }
        $timing->Finish();
        return new Response(true, "ok", $badges);
    }

    // the name in the url, with underscores
    static function Get($name)
    {
        foreach (self::GetAll()->content as $badge) {
            if ($badge["Name"] === $name) {
                return new Response(true, "ok", $badge);
            }
        }
        return new Response(false, "Badge not found");
    }
}
