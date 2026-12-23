<?php

namespace App;

use Tirian\Database\Connection;

class Notifications
{
    // someone commented on a profile, or replied to a comment
    static function Comment($comment)
    {
        $medal = null;
        $snapshot = null;
        $user = null;
        $receivers = [];

        if ($comment["Target_Table"] == "Medals_Data") {
            $medal = $comment["Target_ID"];
        }
        if ($comment["Target_Table"] == "Snapshots_Versions") {
            $snapshot = $comment["Target_ID"];
        }
        if ($comment["Target_Table"] == "Profiles_Data") {
            $user = $comment["Target_ID"];
            $receivers[] = $comment["Target_ID"];
        }

        $type = "comment";
        if ($comment["Parent_Comment_ID"] !== null) {
            $type = "reply";
            $parent = Connection::execSelect("SELECT User_ID FROM Common_Comments WHERE ID = ?", "i", [$comment["Parent_Comment_ID"]]);
            if (count($parent) > 0) {
                $receivers[] = $parent[0]["User_ID"];
            }
        }

        foreach (array_unique($receivers) as $receiver) {
            if ($receiver == $comment["User_ID"]) {
                continue;
            }
            Connection::execOperation(
                "INSERT INTO Notifications (SenderID, ReceiverID, Type, Ref_Users, Ref_Medals, Ref_Snapshots, Ref_Comments, Ref_Comments_Reply, Date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                "iisiiiii",
                [$comment["User_ID"], $receiver, $type, $user, $medal, $snapshot, $comment["ID"], $comment["Parent_Comment_ID"]]
            );
        }
    }
}
