<?php

namespace Site\DataControllers;

use App\Targets;
use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Plugins\Session\Session;

class Votes extends DataController
{
    // takes it back when it's already there
    static function Toggle($table, $id)
    {
        if (!in_array($table, Targets::VOTES, true) || !Targets::Exists($table, $id)) {
            return Response::UserError("You can't vote on that");
        }

        $values = [$id, $table, Session::UserID()];
        $rows = Connection::execSelect("SELECT User_ID FROM Common_Votes WHERE Target_ID = ? AND Target_Table = ? AND User_ID = ?", "isi", $values);
        if (count($rows) > 0) {
            Connection::execOperation("DELETE FROM Common_Votes WHERE Target_ID = ? AND Target_Table = ? AND User_ID = ?", "isi", $values);
            return new Response(true, "vote_remove", "vote_remove");
        }
        Connection::execOperation("INSERT IGNORE INTO Common_Votes (Target_ID, Target_Table, User_ID, Date) VALUES (?, ?, ?, NOW())", "isi", $values);
        return new Response(true, "vote_add", "vote_add");
    }

    static function ScrubUser($userId)
    {
        Connection::execOperation("DELETE FROM Common_Votes WHERE User_ID = ?", "i", [$userId]);
    }
}
