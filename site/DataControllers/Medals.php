<?php

namespace Site\DataControllers;

use App\Osu\Api;
use Jfcherng\Diff\Differ;
use Jfcherng\Diff\Renderer\Text\Unified;
use Site\AppConfig;
use Site\DataControllers\Medals\BeatmapPacks;
use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Debug\Timings;
use Tirian\Plugins\Memcache\Memcache;
use Tirian\Plugins\Translations\Translations;
use Tirian\Utils\Discord;

class Medals extends DataController
{
    const GAMEMODES = ["osu", "taiko", "catch", "mania"];
    const OWNERS_PER_PAGE = 100;
    // below this there isn't enough to compare with
    const SUGGESTIONS_MEDALS = 60;

    // every medal's svg in one file, medal-icon reads it. the time is so a new one isn't cached
    static function IconsUrl()
    {
        return "/assets/medals.json.gz?v=" . filemtime(__DIR__ . "/../../public/assets/medals.json.gz");
    }

    static function GetAll()
    {
        // not Merged_Users, mysql puts that whole view together just for these few names
        $medals = Connection::execSimpleSelect("
            SELECT Medals_Data.*, Medals_Configuration.*,
                GROUP_CONCAT(DISTINCT Medals_Solutions_Mods.Mod SEPARATOR ',') AS Mods,
                GROUP_CONCAT(DISTINCT Medals_Solutions_Beatmaps_Packs.Pack_ID SEPARATOR ',') AS Packs,
                COALESCE(NULLIF(FirstTracked.Name, ''), FirstLoggedIn.Name) AS First_Achieved_Username
            FROM Medals_Data
            LEFT JOIN Medals_Configuration ON Medals_Data.Medal_ID = Medals_Configuration.Medal_ID
            LEFT JOIN Medals_Solutions_Mods ON Medals_Solutions_Mods.Medal_ID = Medals_Data.Medal_ID
            LEFT JOIN Medals_Solutions_Beatmaps_Packs ON Medals_Solutions_Beatmaps_Packs.Medal_ID = Medals_Data.Medal_ID
            LEFT JOIN Rankings_Users FirstTracked ON FirstTracked.ID = Medals_Configuration.First_Achieved_User_ID
            LEFT JOIN System_Users FirstLoggedIn ON FirstLoggedIn.User_ID = Medals_Configuration.First_Achieved_User_ID
            GROUP BY Medals_Data.Medal_ID
        ");

        // separate field, the editor needs the english one
        $timing = new Timings("translate solutions");
        foreach ($medals as $index => $medal) {
            $medals[$index]["Solution_Translated"] = null;
            if ($medal["Solution"] !== null && $medal["Solution"] != "") {
                $medals[$index]["Solution_Translated"] = Translations::Lookup("medal-solutions", $medal["Solution"], "medal " . $medal["Medal_ID"]);
            }
        }
        $timing->Finish();
        return new Response(true, "Success", $medals);
    }

    // [context, comment, text] of every solution for weblate, site/Tasks/PushMedalSolutions.php
    // the context has to be the one GetAll() looks translations up with
    static function SolutionStrings()
    {
        $medals = Connection::execSimpleSelect("
        SELECT Medals_Data.Medal_ID, Medals_Data.Name, Medals_Configuration.Solution
        FROM Medals_Data
        INNER JOIN Medals_Configuration ON Medals_Configuration.Medal_ID = Medals_Data.Medal_ID
        WHERE Medals_Configuration.Solution IS NOT NULL AND Medals_Configuration.Solution != ''
        ORDER BY Medals_Data.Medal_ID
        ");

        $strings = [];
        foreach ($medals as $medal) {
            // context keeps each solution tied to its medal, the name shows up in weblate so translators know which it is
            $strings[] = ["medal " . $medal['Medal_ID'], $medal['Name'], $medal['Solution']];
        }
        return $strings;
    }

    static function Get($id)
    {
        $rows = Connection::execSelect("
            SELECT Medals_Data.*, Medals_Configuration.*,
                GROUP_CONCAT(DISTINCT Medals_Solutions_Mods.Mod SEPARATOR ',') AS Mods,
                GROUP_CONCAT(DISTINCT Medals_Solutions_Beatmaps_Packs.Pack_ID SEPARATOR ',') AS Packs
            FROM Medals_Data
            LEFT JOIN Medals_Configuration ON Medals_Data.Medal_ID = Medals_Configuration.Medal_ID
            LEFT JOIN Medals_Solutions_Mods ON Medals_Solutions_Mods.Medal_ID = Medals_Data.Medal_ID
            LEFT JOIN Medals_Solutions_Beatmaps_Packs ON Medals_Solutions_Beatmaps_Packs.Medal_ID = Medals_Data.Medal_ID
            WHERE Medals_Data.Medal_ID = ?
            GROUP BY Medals_Data.Medal_ID
        ", "i", [$id]);
        if (count($rows) == 0) {
            return new Response(false, "That medal doesn't exist");
        }
        return new Response(true, "Success", $rows[0]);
    }

    // the name of the one with the lowest id, null when there are none
    static function First()
    {
        $rows = Connection::execSimpleSelect("SELECT `Name` FROM `Medals_Data` ORDER BY `Medal_ID` LIMIT 1");
        if (count($rows) > 0) return $rows[0]['Name'];
        return null;
    }

    // these only exist when a medal's solution has a comments-section with that ref
    static function HasCustomComments($ref)
    {
        $rows = Connection::execSelect(
            "SELECT Medal_ID FROM Medals_Configuration WHERE Solution LIKE ? AND Solution LIKE ?",
            "ss",
            ['%section="Custom"%', '%ref="' . (int)$ref . '"%']
        );
        return count($rows) > 0;
    }

    // $data has every field of the editor, empty ones are null
    static function Edit($id, $data)
    {
        $old = self::Get($id);
        if (!$old->success) {
            return Response::UserError("That medal doesn't exist");
        }
        $old = $old->content;

        $fields = [];
        foreach (["Solution", "Video_URL", "Date_Released", "First_Achieved_Date", "First_Achieved_User_ID", "Mods"] as $field) {
            $fields[$field] = $data[$field] ?? null;
            if ($fields[$field] === "") {
                $fields[$field] = null;
            }
        }

        $db = Connection::getConnection();
        $db->begin_transaction();
        try {
            Connection::execOperation(
                "UPDATE Medals_Configuration SET Solution = ?, Video_URL = ?, Supports_Lazer = ?, Supports_Stable = ?, Is_Restricted = ?, Date_Released = ?, First_Achieved_Date = ?, First_Achieved_User_ID = ? WHERE Medal_ID = ?",
                "ssiiissii",
                [
                    $fields["Solution"],
                    $fields["Video_URL"],
                    (int)($data["Supports_Lazer"] ?? 0),
                    (int)($data["Supports_Stable"] ?? 0),
                    (int)($data["Is_Restricted"] ?? 0),
                    $fields["Date_Released"],
                    $fields["First_Achieved_Date"],
                    $fields["First_Achieved_User_ID"],
                    $id,
                ]
            );
            self::SaveMods($id, $fields["Mods"]);
            self::SavePacks($id, $data);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }

        BeatmapPacks::Fill();
        self::ReportEdit($old, self::Get($id)->content);
        return new Response(true, "Success");
    }

    private static function SaveMods($id, $mods)
    {
        Connection::execOperation("DELETE FROM Medals_Solutions_Mods WHERE Medal_ID = ?", "i", [$id]);
        if ($mods === null) {
            return;
        }
        foreach (array_unique(array_map("trim", explode(",", $mods))) as $mod) {
            if ($mod == "") {
                continue;
            }
            Connection::execOperation("INSERT INTO Medals_Solutions_Mods (Medal_ID, `Mod`) VALUES (?, ?)", "is", [$id, $mod]);
        }
    }

    // one pack for each gamemode, ones that didn't change keep their name and length
    private static function SavePacks($id, $data)
    {
        $existing = [];
        foreach (Connection::execSelect("SELECT Pack_ID, Gamemode FROM Medals_Solutions_Beatmaps_Packs WHERE Medal_ID = ?", "i", [$id]) as $row) {
            $existing[$row["Gamemode"]] = $row["Pack_ID"];
        }

        foreach (self::GAMEMODES as $gamemode) {
            $pack = trim((string)($data["Pack_" . $gamemode] ?? ""));
            $before = $existing[$gamemode] ?? "";
            if ($pack == $before) {
                continue;
            }
            if ($before != "") {
                Connection::execOperation("DELETE FROM Medals_Solutions_Beatmaps_Packs WHERE Medal_ID = ? AND Gamemode = ?", "is", [$id, $gamemode]);
            }
            if ($pack != "") {
                Connection::execOperation("INSERT INTO Medals_Solutions_Beatmaps_Packs (Medal_ID, Pack_ID, Gamemode, Name, Link) VALUES (?, ?, ?, '', '')", "iss", [$id, $pack, $gamemode]);
            }
        }
    }

    // what changed goes to the moderators' discord
    private static function ReportEdit($old, $new)
    {
        if (AppConfig::Skip("medal edit webhook", ["MOD_WEBHOOK_EDITS"])) {
            return;
        }

        $text = "";
        foreach ($new as $field => $value) {
            $before = trim((string)$old[$field]);
            $after = trim((string)$value);
            if ($before === $after) {
                continue;
            }
            $differ = new Differ(explode("\n", $before), explode("\n", $after));
            $diff = (new Unified())->render($differ);
            $diff = str_replace("\\ No newline at end of file", "", $diff);
            $diff = preg_replace('/^@@ .+ @@$/m', "", $diff);
            $text .= "## " . $field . "\n```diff\n" . trim($diff) . "\n```\n";
        }
        // discord stops at 4096
        if (mb_strlen($text) > 4000) {
            $text = mb_substr($text, 0, 3990) . "\n```";
        }
        Discord::SendMessage(AppConfig::Get("MOD_WEBHOOK_EDITS"), [
            "embeds" => [
                ["title" => $old["Name"], "description" => "Edited by " . Users::Current()["username"], "color" => 0xff66aa],
                ["title" => "Changes", "description" => $text],
            ],
        ]);
    }

    // medals people with about the same ones have, easier ones first
    static function Suggestions($userId)
    {
        $rows = Connection::execSelect("SELECT Play_Time_Standard, Play_Time_Catch, Play_Time_Taiko, Play_Time_Mania FROM Rankings_Users WHERE ID = ?", "i", [$userId]);
        if (count($rows) == 0) {
            return new Response(false, "We don't have your data just yet. Check back in a few minutes!");
        }
        $hits = [
            "osu" => (int)$rows[0]["Play_Time_Standard"],
            "catch" => (int)$rows[0]["Play_Time_Catch"],
            "taiko" => (int)$rows[0]["Play_Time_Taiko"],
            "mania" => (int)$rows[0]["Play_Time_Mania"],
        ];

        $owned = array_column(Connection::execSelect("SELECT Medal_ID FROM Rankings_Users_Medals WHERE User_ID = ?", "i", [$userId]), "Medal_ID");
        if (count($owned) < self::SUGGESTIONS_MEDALS) {
            return new Response(false, "You need at least 60 medals to get suggestions!");
        }

        $scores = Memcache::Layer("medal_suggestions_" . $userId, function () use ($owned) {
            $placeholders = implode(", ", array_fill(0, count($owned), "?"));
            $rows = Connection::execSelect(
                "SELECT Theirs.Medal_ID, COUNT(*) AS Owners
                FROM (
                    SELECT Shared.User_ID
                    FROM Rankings_Users_Medals Shared
                    INNER JOIN Rankings_Users ON Rankings_Users.ID = Shared.User_ID AND Rankings_Users.Count_Medals >= ?
                    WHERE Shared.Medal_ID IN ($placeholders)
                    GROUP BY Shared.User_ID
                    HAVING COUNT(*) >= " . self::SUGGESTIONS_MEDALS . "
                ) Similar_Users
                INNER JOIN Rankings_Users_Medals Theirs ON Theirs.User_ID = Similar_Users.User_ID
                WHERE Theirs.Medal_ID NOT IN ($placeholders)
                GROUP BY Theirs.Medal_ID",
                "i" . str_repeat("i", count($owned) * 2),
                array_merge([count($owned) - 20], $owned, $owned)
            );
            return array_column($rows, "Owners", "Medal_ID");
        }, 3600);

        arsort($scores);

        $medals = array_column(self::GetAll()->content, null, "Medal_ID");
        $timing = new Timings("score suggestions");
        foreach ($scores as $medalId => $coOccurrence) {
            // main scoring algo
            $freq = $medals[$medalId]['Frequency'] ?? 1;

            // the less rare the medal, the easier it is (probably) - so you should go get it
            $scores[$medalId] = $coOccurrence * pow((float)$freq, 0.9);
            $scores[$medalId] = $scores[$medalId] * 500;

            $medal = $medals[$medalId] ?? null;
            if ($medal === null) {
                unset($scores[$medalId]);
                continue;
            }
            // str_contains doesn't like null
            $medal['Solution'] = $medal['Solution'] ?? '';
            $medal['Grouping'] = $medal['Grouping'] ?? '';

            // if it's an FC it's probably hard
            if (str_contains($medal['Solution'], "FC"))
                $scores[$medalId] = $scores[$medalId] * 0.7;

            // if it's a PFC it's probably even harder
            if (str_contains($medal['Solution'], "PFC"))
                $scores[$medalId] = $scores[$medalId] * 0.6;
            if (str_contains($medal['Solution'], "Pass any ranked"))
                $scores[$medalId] = $scores[$medalId] * 1.3;

            // if the solution is super long it's gonna be complex, so we push it down a bit
            $solutionLength = strlen($medal['Solution']);
            $lengthPenalty = 1 / log(max($solutionLength, 70)); // not much though
            $scores[$medalId] *= $lengthPenalty;

            preg_match('/[\d,]+/', $medal['Name'], $matches);
            if (!empty($matches)) {
                $num = (int)str_replace(',', '', $matches[0]);
                // if there's a number in the title that probably means it's a combo/plays/keys/etc medal
                // these can be pushed down since it's basically "do you have spare time?"
                if($num > 10000) $num = 10000;
                $penalty = 1 / (1 + log($num / 400, 12));
                $scores[$medalId] *= $penalty;

            }

            if (str_contains($medal['Grouping'], "Hush")) {
                // hush-hush medals are more fun!
                $scores[$medalId] *= 3.3;
            }
            if (str_contains($medal['Grouping'], "Pack") || str_contains($medal['Grouping'], "Spotlight")) {
                // pack medals are NOT fun
                $scores[$medalId] *= 0.2;
            }

            if (str_contains($medal['Grouping'], "Dedication")) {
                // not that exciting
                $scores[$medalId] *= 0.9;
            }

            preg_match('/<star-rating>(\d+\+?)<\/star-rating>/', $medal['Solution'], $matches);
            if (!empty($matches)) {
                $num = (int)$matches[1]; // "6" or "6+"

                if($num <= 3) {
                    // under 3 star map, probably easy
                    $scores[$medalId] *= 6;
                }
                if($num > 6) {
                    $scores[$medalId] *= 0.5;
                }
            }

            if($medal['Gamemode'] == "") $medal['Gamemode'] = "osu"; // TODO: this should just be their most played mode instead of osu hardcoded
            $scores[$medalId] *= pow($hits[$medal['Gamemode']]/100000, 1.03);
        }
        arsort($scores);
        $timing->Finish();

        $suggestions = [];
        foreach (array_slice($scores, 0, 20, true) as $medalId => $score) {
            $suggestions[] = ["Medal" => (int)$medalId, "Score" => round($score, 4)];
        }
        return new Response(true, "Success", $suggestions);
    }

    // old votes don't have a date, so they use the one of their comment or beatmap
    static function Popular($days, $limit)
    {
        return Connection::execSelect("
            SELECT Medals_Data.Medal_ID, Medals_Data.Name, SUM(Activity.Score) AS Score
            FROM (
                -- or one long argument wins
                SELECT Target_ID AS Medal_ID, COUNT(DISTINCT User_ID) * 2 AS Score
                FROM Common_Comments
                WHERE Target_Table = 'Medals_Data' AND Deleted = 0 AND Date > DATE_SUB(NOW(), INTERVAL ? DAY)
                GROUP BY Target_ID

                UNION ALL

                SELECT Medal_ID, COUNT(*) * 3 AS Score
                FROM Medals_Beatmaps
                WHERE Deleted = 0 AND Beatmap_Submitted_Date > DATE_SUB(NOW(), INTERVAL ? DAY)
                GROUP BY Medal_ID

                UNION ALL

                SELECT Common_Comments.Target_ID AS Medal_ID, COUNT(*) AS Score
                FROM Common_Comments
                INNER JOIN Common_Votes ON Common_Votes.Target_Table = 'Common_Comments' AND Common_Votes.Target_ID = Common_Comments.ID
                WHERE Common_Comments.Target_Table = 'Medals_Data' AND Common_Comments.Deleted = 0
                    AND COALESCE(Common_Votes.Date, Common_Comments.Date) > DATE_SUB(NOW(), INTERVAL ? DAY)
                GROUP BY Common_Comments.Target_ID

                UNION ALL

                SELECT Medals_Beatmaps.Medal_ID, COUNT(*) AS Score
                FROM Medals_Beatmaps
                INNER JOIN Common_Votes ON Common_Votes.Target_Table = 'Medals_Beatmaps' AND Common_Votes.Target_ID = Medals_Beatmaps.ID
                WHERE Medals_Beatmaps.Deleted = 0
                    AND COALESCE(Common_Votes.Date, Medals_Beatmaps.Beatmap_Submitted_Date) > DATE_SUB(NOW(), INTERVAL ? DAY)
                GROUP BY Medals_Beatmaps.Medal_ID
            ) Activity
            INNER JOIN Medals_Data ON Medals_Data.Medal_ID = Activity.Medal_ID
            GROUP BY Medals_Data.Medal_ID, Medals_Data.Name
            ORDER BY Score DESC, Medals_Data.Medal_ID DESC
            LIMIT ?
        ", "iiiii", [$days, $days, $days, $days, $limit], "medals_popular_activity_" . $days . "_" . $limit, 3600);
    }

    static function MostDiscussed($days, $limit)
    {
        return Connection::execSelect("
            SELECT Medals_Data.Medal_ID, Medals_Data.Name, COUNT(*) AS Count
            FROM Common_Comments
            INNER JOIN Medals_Data ON Medals_Data.Medal_ID = Common_Comments.Target_ID
            WHERE Common_Comments.Target_Table = 'Medals_Data' AND Common_Comments.Deleted = 0
                AND Common_Comments.Date > DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY Medals_Data.Medal_ID, Medals_Data.Name
            ORDER BY Count DESC
            LIMIT ?
        ", "ii", [$days, $limit], "medals_discussed_" . $days . "_" . $limit, 3600);
    }

    static function GetFor($userId)
    {
        $tracked = Connection::execSelect("SELECT ID FROM Rankings_Users WHERE ID = ? AND Is_Restricted = 0", "i", [$userId]);
        if (count($tracked) > 0) {
            $rows = Connection::execSelect("SELECT Medal_ID FROM Rankings_Users_Medals WHERE User_ID = ? ORDER BY Medal_ID", "i", [$userId]);
            return new Response(true, "Success", ["source" => "osekai", "medals" => array_column($rows, "Medal_ID")]);
        }

        // not tracked, ask osu! directly. cached so this can't be used to spam the api
        $medals = Memcache::Layer("user_medals_osu_" . $userId, function () use ($userId) {
            $user = Api::User($userId);
            if ($user === null) {
                return null;
            }
            $ids = array_map("intval", array_column($user["user_achievements"] ?? [], "achievement_id"));
            sort($ids);
            return $ids;
        }, 600);
        if ($medals === null) {
            return new Response(false, "User not found");
        }
        return new Response(true, "Success", ["source" => "osu", "medals" => $medals]);
    }

    static function Owners($id, $page = 0)
    {
        return Connection::execSelect("
            SELECT Rankings_Users_Medals.*, Rankings_Users.*, COALESCE(NULLIF(Rankings_Users.Name, ''), System_Users.Name) AS Name
            FROM Rankings_Users_Medals
            LEFT JOIN Rankings_Users ON Rankings_Users.ID = Rankings_Users_Medals.User_ID
            LEFT JOIN System_Users ON System_Users.User_ID = Rankings_Users_Medals.User_ID
            WHERE Rankings_Users_Medals.Medal_ID = ? AND COALESCE(NULLIF(Rankings_Users.Name, ''), System_Users.Name, '') != ''
                AND COALESCE(Rankings_Users.Is_Restricted, 0) = 0
            ORDER BY Rankings_Users_Medals.Achieved_At
            LIMIT ?, ?
        ", "iii", [$id, max(0, $page) * self::OWNERS_PER_PAGE, self::OWNERS_PER_PAGE]);
    }

    // how many people had it on each day
    static function Adoption($id)
    {
        $days = Connection::execSelect("
            SELECT DATE(Achieved_At) AS Date, COUNT(*) AS Users_Earned
            FROM Rankings_Users_Medals
            WHERE Medal_ID = ? AND Achieved_At IS NOT NULL
            GROUP BY DATE(Achieved_At)
            ORDER BY Date ASC
        ", "i", [$id]);

        $total = 0;
        foreach ($days as $index => $day) {
            $total += $day["Users_Earned"];
            $days[$index]["Total"] = $total;
        }
        return $days;
    }

    // nothing uses favourites, but the old site's are still in there
    static function ScrubUser($userId)
    {
        Connection::execOperation("DELETE FROM Medals_Favourites WHERE User_ID = ?", "i", [$userId]);
    }
}
