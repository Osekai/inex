<?php

namespace Site\DataControllers;

use Tirian\API\API;
use Tirian\API\DataController;
use Tirian\API\Response;
use Tirian\Database\Connection;

// /api/profiles/...
class Profiles extends DataController
{
    // the card you get when hovering a link to someone
    #[API(method: 'GET|POST', path: 'quick/{id}')]
    function Quick($id)
    {
        $rows = Connection::execSelect(
            "SELECT Merged_Users.*, Rankings_Users.*, Merged_Users.Name, (SELECT COUNT(*) FROM Medals_Data) AS Medals_Total
            FROM Merged_Users
            LEFT JOIN Rankings_Users ON Merged_Users.User_ID = Rankings_Users.ID
            WHERE Merged_Users.User_ID = ?",
            "i",
            [(int)$id]
        );
        if (count($rows) == 0) {
            return new Response(false, "User not found");
        }
        return new Response(true, "ok", $rows[0]);
    }
}
