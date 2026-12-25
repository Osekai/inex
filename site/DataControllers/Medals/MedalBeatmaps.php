<?php

namespace Site\DataControllers\Medals;

use App\Text;
use Site\AppConfig;
use Site\DataControllers\Beatmaps;
use Site\DataControllers\Medals;
use Site\DataControllers\Users;
use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Frontend\Embed;
use Tirian\Plugins\Session\Session;
use Tirian\Utils\Discord;

// beatmaps people submitted for a medal
class MedalBeatmaps extends DataController
{
    static function Get($id)
    {
        $rows = Connection::execSelect("SELECT * FROM Medals_Beatmaps WHERE ID = ? AND Deleted = 0", "i", [$id]);
        if (count($rows) == 0) {
            return new Response(false, "That beatmap is gone already");
        }
        return new Response(true, "ok", $rows[0]);
    }

    // newer ones need fewer votes to get to the top. $beatmapId gives only that one
    static function GetFor($medalId, $beatmapId = null)
    {
        $where = "";
        $types = "ii";
        // nobody has id 0, so HasVoted is always 0 when logged out
        $values = [Session::UserID() ?? 0, $medalId];
        if ($beatmapId !== null) {
            $where = "AND Medals_Beatmaps.Beatmap_ID = ?";
            $types .= "i";
            $values[] = $beatmapId;
        }

        $beatmaps = Connection::execSelect("
            SELECT Beatmaps_Data.*, Medals_Beatmaps.*, COALESCE(NULLIF(Rankings_Users.Name, ''), System_Users.Name) AS Submitted_Username,
                (SELECT COUNT(*) FROM Common_Votes
                    WHERE Common_Votes.Target_Table = 'Medals_Beatmaps' AND Common_Votes.Target_ID = Medals_Beatmaps.ID) AS VoteCount,
                (SELECT COUNT(*) FROM Common_Votes
                    WHERE Common_Votes.Target_Table = 'Medals_Beatmaps' AND Common_Votes.Target_ID = Medals_Beatmaps.ID AND Common_Votes.User_ID = ?) AS HasVoted
            FROM Medals_Beatmaps
            LEFT JOIN Beatmaps_Data ON Medals_Beatmaps.Beatmap_ID = Beatmaps_Data.Beatmap_ID
            LEFT JOIN Rankings_Users ON Rankings_Users.ID = Medals_Beatmaps.Beatmap_Submitted_User_ID
            LEFT JOIN System_Users ON System_Users.User_ID = Medals_Beatmaps.Beatmap_Submitted_User_ID
            WHERE Medals_Beatmaps.Medal_ID = ? AND Medals_Beatmaps.Deleted = 0 $where
            GROUP BY Medals_Beatmaps.Beatmap_ID
            ORDER BY Medals_Beatmaps.ID DESC
        ", $types, $values);

        foreach ($beatmaps as $index => $beatmap) {
            $beatmaps[$index]["User"] = null;
            // the first imports have no real submitter
            if ($beatmap["Beatmap_Submitted_User_ID"] >= 2) {
                $beatmaps[$index]["User"] = [
                    "User_ID" => $beatmap["Beatmap_Submitted_User_ID"],
                    "Username" => $beatmap["Submitted_Username"],
                ];
            }
            unset($beatmaps[$index]["Submitted_Username"]);

            $months = (time() - strtotime((string)$beatmap["Beatmap_Submitted_Date"])) / (60 * 60 * 24 * 30);
            $beatmaps[$index]["Score"] = $beatmap["VoteCount"] - ($months / 6);
        }
        usort($beatmaps, function ($a, $b) {
            return $b["Score"] <=> $a["Score"];
        });
        return new Response(true, "beatmaps", $beatmaps);
    }

    static function Create($data)
    {
        $medalId = $data['Medal_ID'] ?? 0;
        $url = $data['URL'] ?? "";
        $note = $data['Note'] ?? "";

        // the last number, /beatmapsets/1#osu/2 and /b/2 both have the difficulty there
        $path = explode("?", (string)$url)[0];
        if (!preg_match('#^https?://osu\.ppy\.sh/(?:beatmapsets/\d+(?:\#|%23)\w+/|b/|beatmaps/)(\d+)/?$#', trim($path), $match)) {
            return Response::UserError("That's not a link to a beatmap's difficulty");
        }
        $beatmapId = (int)$match[1];

        $medal = Medals::Get($medalId);
        if (!$medal->success) {
            return Response::UserError("That medal doesn't exist");
        }
        $medal = $medal->content;
        if ($medal["Is_Restricted"] == 1) {
            return Response::UserError("You can't add beatmaps to this medal");
        }

        $beatmap = Beatmaps::Get($beatmapId);
        if (!$beatmap->success) {
            return Response::UserError("osu! doesn't know that beatmap");
        }
        $beatmap = $beatmap->content;
        if (in_array($beatmap["Status"], ["graveyard", "pending", "wip"])) {
            return Response::UserError("Map is graveyarded");
        }
        if (count(self::GetFor($medalId, $beatmapId)->content) > 0) {
            return Response::UserError("That beatmap is already here");
        }
        Beatmaps::Create($beatmap);

        $note = mb_substr(Text::Clean((string)$note), 0, 2000);
        if ($note == "") {
            Connection::execOperation(
                "INSERT INTO Medals_Beatmaps (Medal_ID, Beatmap_ID, Beatmap_Submitted_User_ID, Beatmap_Submitted_Date) VALUES (?, ?, ?, NOW())",
                "iii",
                [$medalId, $beatmapId, Session::UserID()]
            );
        } else {
            Connection::execOperation(
                "INSERT INTO Medals_Beatmaps (Medal_ID, Beatmap_ID, Beatmap_Submitted_User_ID, Beatmap_Submitted_Date, Note, Note_Submitted_User_ID, Note_Submitted_Date) VALUES (?, ?, ?, NOW(), ?, ?, NOW())",
                "iiisi",
                [$medalId, $beatmapId, Session::UserID(), $note, Session::UserID()]
            );
        }
        return new Response(true, "", self::GetFor($medalId, $beatmapId)->content[0]);
    }

    static function SoftDelete($id)
    {
        Connection::execOperation("UPDATE Medals_Beatmaps SET Deleted = 1 WHERE ID = ?", "i", [$id]);
        return new Response(true, "ok");
    }

    static function Report($id, $reason)
    {
        $row = self::Get($id);
        if (!$row->success) {
            return Response::UserError("That beatmap is gone already");
        }
        $row = $row->content;
        $medal = Medals::Get($row["Medal_ID"])->content;
        $beatmap = self::GetFor($row["Medal_ID"], $row["Beatmap_ID"])->content[0];

        if (!AppConfig::Skip("beatmap report", ["MOD_WEBHOOK"])) {
            $title = $beatmap["Song_Title"] . " - " . $beatmap["Song_Artist"] . " (by " . $beatmap["Mapper_Name"] . ") [" . $beatmap["Difficulty_Name"] . "]";
            Discord::SendMessage(AppConfig::Get("MOD_WEBHOOK"), [
                "content" => "Report from " . Users::Current()["username"],
                "username" => "BEATMAP",
                "avatar_url" => "https://a.ppy.sh/" . Session::UserID(),
                "embeds" => [[
                    "title" => mb_substr($title, 0, 250),
                    "description" => mb_substr(Text::Clean((string)$reason), 0, 4000),
                    "url" => Embed::Absolute("/medals/" . rawurlencode($medal["Name"])),
                    "color" => 0xff66aa,
                    "footer" => [
                        "text" => $medal["Name"],
                        "icon_url" => Embed::Absolute("/assets/medals/web/" . rawurlencode($medal["Link"])),
                    ],
                ]],
            ]);
        }
        return new Response(true, "ok");
    }

    // ones other people voted for stay, just without a submitter
    static function ScrubUser($userId)
    {
        Connection::execOperation(
            "UPDATE Medals_Beatmaps SET Beatmap_Submitted_User_ID = NULL
            WHERE Beatmap_Submitted_User_ID = ? AND Deleted = 0 AND EXISTS (
                SELECT 1 FROM Common_Votes
                WHERE Common_Votes.Target_Table = 'Medals_Beatmaps' AND Common_Votes.Target_ID = Medals_Beatmaps.ID AND Common_Votes.User_ID != ?
            )",
            "ii",
            [$userId, $userId]
        );
        // votes first, they're found through the beatmaps
        Connection::execOperation(
            "DELETE FROM Common_Votes WHERE Target_Table = 'Medals_Beatmaps' AND Target_ID IN (SELECT ID FROM Medals_Beatmaps WHERE Beatmap_Submitted_User_ID = ?)",
            "i",
            [$userId]
        );
        Connection::execOperation("DELETE FROM Medals_Beatmaps WHERE Beatmap_Submitted_User_ID = ?", "i", [$userId]);
        Connection::execOperation("UPDATE Medals_Beatmaps SET Note_Submitted_User_ID = NULL WHERE Note_Submitted_User_ID = ?", "i", [$userId]);
    }
}
