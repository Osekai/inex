<?php

namespace Site\DataControllers;

use App\Targets;
use App\Text;
use Site\AppConfig;
use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Frontend\DiscordCard;
use Tirian\Frontend\Embed;
use Tirian\Plugins\Roles\Roles;
use Tirian\Plugins\Session\Session;
use Tirian\Services;
use Tirian\Utils\Discord;

// one level of replies, on anything in Targets::COMMENTS
class Comments extends DataController
{
    static function Get($id)
    {
        $comment = self::Row($id);
        if ($comment === null) {
            return new Response(false, "That comment is gone already");
        }
        return new Response(true, "", $comment);
    }

    private static function Row($id)
    {
        $rows = Connection::execSelect("SELECT * FROM Common_Comments WHERE ID = ? AND Deleted = 0", "i", [$id]);
        if (count($rows) == 0) {
            return null;
        }
        return $rows[0];
    }

    // the top ones, or the replies to $parent. the text is what they typed, the frontend escapes it
    static function GetFor($id, $table = null, $parent = null)
    {
        if (!in_array($table, Targets::COMMENTS, true) || !Targets::Exists($table, $id)) {
            return new Response(false, "invalid_id");
        }
        $id = (int)$id;
        if ($parent === null) {
            return new Response(true, "ok", self::Fetch("Common_Comments.Target_Table = ? AND Common_Comments.Target_ID = ? AND Common_Comments.Parent_Comment_ID IS NULL", "si", [$table, $id]));
        }
        return new Response(true, "ok", self::Fetch("Common_Comments.Target_Table = ? AND Common_Comments.Target_ID = ? AND Common_Comments.Parent_Comment_ID = ?", "sii", [$table, $id, $parent]));
    }

    static function ForCard($id, $table)
    {
        $texts = [];
        foreach (array_slice(self::GetFor($id, $table)->content, 0, 3) as $comment) {
            $name = "**" . DiscordCard::Link($comment["Username"] ?? trText("Unknown"), "/profiles/" . $comment["User_ID"]) . "**";
            if ($comment["VoteCount"] > 0) {
                $name .= " · +" . $comment["VoteCount"];
            }
            $text = trim(preg_replace('/\s+/u', " ", $comment["Text"]));
            if (mb_strlen($text) > 200) {
                $text = rtrim(mb_substr($text, 0, 199)) . "…";
            }
            $texts[] = $name . "\n> " . DiscordCard::Escape($text);
        }
        return $texts;
    }

    private static function Fetch($where, $types, $values)
    {
        // nobody has id 0, so HasVoted is always 0 when logged out
        $comments = Connection::execSelect("
            SELECT Common_Comments.*, System_Users.Name AS Username, Rankings_Users.Count_Medals AS Medals,
                (SELECT COUNT(*) FROM Medals_Data) AS Medals_Total,
                (SELECT COUNT(*) FROM Common_Comments Children WHERE Children.Parent_Comment_ID = Common_Comments.ID AND Children.Deleted = 0) AS Replies,
                (SELECT COUNT(*) FROM Common_Votes
                    WHERE Common_Votes.Target_Table = 'Common_Comments' AND Common_Votes.Target_ID = Common_Comments.ID) AS VoteCount,
                (SELECT COUNT(*) FROM Common_Votes
                    WHERE Common_Votes.Target_Table = 'Common_Comments' AND Common_Votes.Target_ID = Common_Comments.ID AND Common_Votes.User_ID = ?) AS HasVoted
            FROM Common_Comments
            LEFT JOIN System_Users ON System_Users.User_ID = Common_Comments.User_ID
            LEFT JOIN Rankings_Users ON Rankings_Users.ID = Common_Comments.User_ID
            WHERE Common_Comments.Deleted = 0 AND $where
            ORDER BY Is_Pinned DESC, VoteCount DESC, Replies DESC
        ", "i" . $types, array_merge([Session::UserID() ?? 0], $values));

        $roles = Roles::ForUsers(array_column($comments, "User_ID"));
        foreach ($comments as $index => $comment) {
            $comments[$index]["Roles"] = $roles[$comment["User_ID"]];
        }
        return $comments;
    }

    static function Create($data)
    {
        $table = $data['Target_Table'] ?? '';
        $id = $data['Target_ID'] ?? '';
        $text = $data['Text'] ?? "";
        $parent = $data['Parent_Comment_ID'] ?? null;

        if (!in_array($table, Targets::COMMENTS, true) || !Targets::Exists($table, $id)) {
            return Response::UserError("You can't comment on that");
        }
        $text = Text::Clean((string)$text);
        if ($text == "") {
            return Response::UserError("Write something first");
        }

        if ($parent !== null) {
            $parentRow = self::Row($parent);
            if ($parentRow === null || $parentRow["Target_Table"] != $table || $parentRow["Target_ID"] != $id) {
                return Response::UserError("That comment is gone already");
            }
        }

        Connection::execOperation(
            "INSERT INTO Common_Comments (Target_ID, Target_Table, User_ID, Parent_Comment_ID, Text, Date, Is_Pinned) VALUES (?, ?, ?, ?, ?, NOW(), 0)",
            "isiis",
            [$id, $table, Session::UserID(), $parent, $text]
        );
        $commentId = Connection::getLastInsertId();
        $comment = self::Row($commentId);
        Notifications::Comment($comment);
        self::SendToBot($comment);

        return new Response(true, "", self::Fetch("Common_Comments.ID = ?", "i", [$commentId])[0]);
    }

    // the discord bot posts every new comment
    private static function SendToBot($comment)
    {
        Services::Send("Ampra", "comment", [
            "comment" => $comment,
            "user" => [
                "id" => Session::UserID(),
                "username" => Users::Current()["username"],
            ],
            "url" => self::Url($comment),
            "title" => self::Title($comment),
        ]);
    }

    // what the comment is on
    private static function Title($comment)
    {
        if ($comment["Target_Table"] == "Medals_Data") {
            return Medals::Get($comment["Target_ID"])->content["Name"];
        }
        if ($comment["Target_Table"] == "Profiles_Data") {
            // not everyone is in our database, so fall back to something generic
            $target = Connection::execSelect("SELECT Name FROM Merged_Users WHERE User_ID = ?", "i", [$comment["Target_ID"]]);
            if (count($target) > 0) {
                return $target[0]["Name"] . "'s profile";
            }
            return "a profile";
        }
        if ($comment["Target_Table"] == "Archive_Versions") {
            $version = Connection::execSelect("SELECT Version FROM Archive_Versions WHERE ID = ?", "i", [$comment["Target_ID"]]);
            if (count($version) > 0) {
                return $version[0]["Version"];
            }
            return "a version on Archive";
        }
        $rows = Connection::execSelect(
            "SELECT Medals_Data.Name FROM Medals_Data INNER JOIN Medals_Configuration ON Medals_Configuration.Medal_ID = Medals_Data.Medal_ID WHERE Medals_Configuration.Solution LIKE ? AND Medals_Configuration.Solution LIKE ?",
            "ss",
            ['%section="Custom"%', '%ref="' . (int)$comment["Target_ID"] . '"%']
        );
        if (count($rows) > 0) {
            return $rows[0]["Name"];
        }
        return "a medal";
    }

    static function SoftDelete($id)
    {
        Connection::execOperation("UPDATE Common_Comments SET Deleted = 1 WHERE ID = ?", "i", [$id]);
        return new Response(true, "ok");
    }

    static function TogglePin($id)
    {
        Connection::execOperation("UPDATE Common_Comments SET Is_Pinned = IF(Is_Pinned = 1, 0, 1) WHERE ID = ?", "i", [$id]);
    }

    static function Report($id, $reason)
    {
        $comment = self::Row($id);
        if ($comment === null) {
            return Response::UserError("That comment is gone already");
        }

        if (!AppConfig::Skip("comment report", ["MOD_WEBHOOK"])) {
            $url = Embed::Absolute(self::Url($comment));
            Discord::SendMessage(AppConfig::Get("MOD_WEBHOOK"), [
                "content" => "Report from " . Users::Current()["username"],
                "username" => "COMMENT",
                "avatar_url" => "https://a.ppy.sh/" . Session::UserID(),
                "embeds" => [[
                    "title" => "Comment report on " . $url,
                    "description" => mb_substr(Text::Clean((string)$reason), 0, 4000),
                    "url" => $url,
                    "color" => 0x66aaff,
                    "fields" => [["name" => "Comment Content", "value" => mb_substr($comment["Text"], 0, 1000)]],
                    "footer" => [
                        "text" => $comment["Target_Table"] . ":" . $comment["Target_ID"],
                        "icon_url" => "https://a.ppy.sh/" . $comment["User_ID"],
                    ],
                ]],
            ]);
        }
        return new Response(true, "ok");
    }

    // the page a comment is on
    static function Url($comment)
    {
        if ($comment["Target_Table"] == "Medals_Data") {
            return "/medals/" . $comment["Target_ID"];
        }
        if ($comment["Target_Table"] == "Archive_Versions") {
            return "/archive/" . $comment["Target_ID"];
        }
        if ($comment["Target_Table"] == "Custom") {
            // whichever medal has it in its solution
            $rows = Connection::execSelect(
                "SELECT Medal_ID FROM Medals_Configuration WHERE Solution LIKE ? AND Solution LIKE ?",
                "ss",
                ['%section="Custom"%', '%ref="' . $comment["Target_ID"] . '"%']
            );
            if (count($rows) > 0) {
                return "/medals/" . $rows[0]["Medal_ID"];
            }
            return "/medals";
        }
        return "/profiles/" . $comment["Target_ID"];
    }

    // theirs, and everything on their profile
    static function ScrubUser($userId)
    {
        // votes first, they're found through the comments
        Connection::execOperation(
            "DELETE FROM Common_Votes WHERE Target_Table = 'Common_Comments' AND Target_ID IN (SELECT ID FROM Common_Comments WHERE User_ID = ? OR (Target_Table = 'Profiles_Data' AND Target_ID = ?))",
            "ii",
            [$userId, $userId]
        );
        Connection::execOperation("DELETE FROM Common_Comments WHERE User_ID = ? OR (Target_Table = 'Profiles_Data' AND Target_ID = ?)", "ii", [$userId, $userId]);
    }
}
