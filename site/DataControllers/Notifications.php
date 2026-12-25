<?php

namespace Site\DataControllers;

use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;

class Notifications extends DataController
{
    // someone commented on a profile, or replied to a comment
    static function Comment($comment)
    {
        // these are inside a medal's solution, there's nothing to link to
        if ($comment["Target_Table"] == "Custom") {
            return;
        }

        $medal = null;
        $archive = null;
        $user = null;
        $receivers = [];

        if ($comment["Target_Table"] == "Medals_Data") {
            $medal = $comment["Target_ID"];
        }
        if ($comment["Target_Table"] == "Archive_Versions") {
            $archive = $comment["Target_ID"];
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
                "INSERT INTO Notifications (SenderID, ReceiverID, Type, Ref_Users, Ref_Medals, Ref_Archive, Ref_Comments, Ref_Comments_Reply, Date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                "iisiiiii",
                [$comment["User_ID"], $receiver, $type, $user, $medal, $archive, $comment["ID"], $comment["Parent_Comment_ID"]]
            );
        }
    }

    const PER_PAGE = 50;

    static function GetFor($userId, $offset = 0)
    {
        // replies inside a medal's solution used to save ones that link to nothing
        // not Merged_Users, mysql puts that whole view together just for these few names
        $rows = Connection::execSelect("
            SELECT Notifications.*,
                COALESCE(NULLIF(SenderTracked.Name, ''), SenderLoggedIn.Name) AS Sender_Name,
                COALESCE(NULLIF(ProfileTracked.Name, ''), ProfileLoggedIn.Name) AS Profile_Name,
                Medals_Data.Name AS Medal_Name,
                Archive_Versions.Version AS Archive_Version,
                Comment.User_ID AS Comment_User_ID, Comment.Text AS Comment_Text,
                Parent.User_ID AS Parent_User_ID, Parent.Text AS Parent_Text
            FROM Notifications
            LEFT JOIN Rankings_Users SenderTracked ON SenderTracked.ID = Notifications.SenderID
            LEFT JOIN System_Users SenderLoggedIn ON SenderLoggedIn.User_ID = Notifications.SenderID
            LEFT JOIN Rankings_Users ProfileTracked ON ProfileTracked.ID = Notifications.Ref_Users
            LEFT JOIN System_Users ProfileLoggedIn ON ProfileLoggedIn.User_ID = Notifications.Ref_Users
            LEFT JOIN Medals_Data ON Medals_Data.Medal_ID = Notifications.Ref_Medals
            LEFT JOIN Archive_Versions ON Archive_Versions.ID = Notifications.Ref_Archive
            LEFT JOIN Common_Comments Comment ON Comment.ID = Notifications.Ref_Comments AND Comment.Deleted = 0
            LEFT JOIN Common_Comments Parent ON Parent.ID = Notifications.Ref_Comments_Reply AND Parent.Deleted = 0
            WHERE Notifications.ReceiverID = ? AND Notifications.SenderID != ?
                AND COALESCE(Notifications.Ref_Medals, Notifications.Ref_Archive, Notifications.Ref_Users) IS NOT NULL
            ORDER BY Notifications.Date DESC
            LIMIT ? OFFSET ?
        ", "iiii", [$userId, $userId, self::PER_PAGE, $offset]);

        return new Response(true, "ok", array_map([self::class, "Shape"], $rows));
    }

    // the refs as objects, like the old site's view had them
    private static function Shape($row)
    {
        $item = [];
        foreach (["ID", "SenderID", "ReceiverID", "Type", "Ref_Users", "Ref_Medals", "Ref_Archive", "Ref_Comments", "Ref_Comments_Reply", "Date", "Read", "Dismissed"] as $column) {
            $item[$column] = $row[$column];
        }

        $item["SenderData"] = ["User_ID" => $row["SenderID"], "Name" => $row["Sender_Name"] ?? (string)$row["SenderID"]];

        $item["Ref_Users_Data"] = null;
        if ($row["Profile_Name"] !== null) {
            $item["Ref_Users_Data"] = ["User_ID" => $row["Ref_Users"], "Name" => $row["Profile_Name"]];
        }
        $item["Ref_Medals_Data"] = null;
        if ($row["Medal_Name"] !== null) {
            $item["Ref_Medals_Data"] = ["Medal_ID" => $row["Ref_Medals"], "Name" => $row["Medal_Name"]];
        }
        $item["Ref_Archive_Data"] = null;
        if ($row["Archive_Version"] !== null) {
            $item["Ref_Archive_Data"] = ["ID" => $row["Ref_Archive"], "Version" => $row["Archive_Version"]];
        }
        $item["Ref_Comments_Data"] = null;
        if ($row["Comment_User_ID"] !== null) {
            $item["Ref_Comments_Data"] = ["User_ID" => $row["Comment_User_ID"], "Text" => $row["Comment_Text"]];
        }
        $item["Ref_Comments_Reply_Data"] = null;
        if ($row["Parent_User_ID"] !== null) {
            $item["Ref_Comments_Reply_Data"] = ["User_ID" => $row["Parent_User_ID"], "Text" => $row["Parent_Text"]];
        }
        return $item;
    }

    static function UnreadCount($userId)
    {
        $rows = Connection::execSelect(
            "SELECT COUNT(*) AS Count FROM Notifications WHERE `Read` = 0 AND ReceiverID = ? AND SenderID != ? AND COALESCE(Ref_Medals, Ref_Archive, Ref_Users) IS NOT NULL",
            "ii",
            [$userId, $userId]
        );
        return $rows[0]["Count"];
    }

    static function SetRead($userId, $ids)
    {
        if (count($ids) === 0) {
            return;
        }
        $placeholders = implode(",", array_fill(0, count($ids), "?"));
        // Date updates itself on any change unless it's set
        Connection::execOperation(
            "UPDATE Notifications SET `Read` = 1, `Date` = `Date` WHERE ID IN ($placeholders) AND ReceiverID = ?",
            str_repeat("i", count($ids)) . "i",
            array_merge($ids, [$userId])
        );
    }

    // sent, received, or about their profile
    static function ScrubUser($userId)
    {
        Connection::execOperation("DELETE FROM Notifications WHERE SenderID = ? OR ReceiverID = ? OR Ref_Users = ?", "iii", [$userId, $userId, $userId]);
    }
}
