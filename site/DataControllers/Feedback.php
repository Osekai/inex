<?php

namespace Site\DataControllers;

use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Plugins\Session\Session;
use Tirian\Services;

class Feedback extends DataController
{
    static function Create($item, $kind = "bug")
    {
        $table = "UserFeedback_Bug";
        $message = "bug";
        if ($kind == "feedback") {
            $table = "UserFeedback_Feedback";
            $message = "feedback";
        }

        Connection::insert($table, $item);

        $item["UserData"] = [
            "id" => Session::UserID(),
            "username" => Users::Current()["username"],
        ];
        Services::Send("Ampra", $message, $item);

        return new Response(true, "ok");
    }

    static function ScrubUser($userId)
    {
        Connection::execOperation("DELETE FROM UserFeedback_Bug WHERE Creator = ?", "i", [$userId]);
        Connection::execOperation("DELETE FROM UserFeedback_Feedback WHERE Creator = ?", "i", [$userId]);
    }
}
