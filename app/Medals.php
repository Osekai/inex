<?php

namespace App;

use App\Osu\Api;
use Jfcherng\Diff\Differ;
use Jfcherng\Diff\Renderer\Text\Unified;
use Site\AppConfig;
use Tirian\API\Response;
use Tirian\Database\Connection;
use Tirian\Debug\Timings;
use Tirian\Plugins\Memcache\Memcache;
use Tirian\Plugins\Translations\Translations;
use Tirian\Utils\Discord;

class Medals
{
    const GAMEMODES = ["osu", "taiko", "catch", "mania"];
    const OWNERS_PER_PAGE = 100;
    // below this there isn't enough to compare with
    const SUGGESTIONS_MEDALS = 60;

    // every medal's svg in one file, medal-icon reads it. the time is so a new one isn't cached
    static function IconsUrl()
    {
        return "/assets/medals.json.gz?v=" . filemtime(__DIR__ . "/../public/assets/medals.json.gz");
    }

    static function All()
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
        return $medals;
    }

    // [context, comment, text] of every solution for weblate, site/Tasks/PushMedalSolutions.php
    // the context has to be the one All() looks translations up with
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
            return null;
        }
        return $rows[0];
    }

    // $data has every field of the editor, empty ones are null
    static function Save($id, $data)
    {
        $old = self::Get($id);
        if ($old === null) {
            return Response::UserError("That medal doesn't exist");
        }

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
        self::ReportEdit($old, self::Get($id));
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
                ["title" => $old["Name"], "description" => "Edited by " . User::Current()["username"], "color" => 0xff66aa],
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
        $playTime = [
            "osu" => (int)$rows[0]["Play_Time_Standard"],
            "catch" => (int)$rows[0]["Play_Time_Catch"],
            "fruits" => (int)$rows[0]["Play_Time_Catch"],
            "taiko" => (int)$rows[0]["Play_Time_Taiko"],
            "mania" => (int)$rows[0]["Play_Time_Mania"],
        ];

        $owned = array_column(Connection::execSelect("SELECT Medal_ID FROM Rankings_Users_Medals WHERE User_ID = ?", "i", [$userId]), "Medal_ID");
        if (count($owned) < self::SUGGESTIONS_MEDALS) {
            return new Response(false, "You need at least 60 medals to get suggestions!");
        }

        $counts = Memcache::Layer("medal_suggestions_" . $userId, function () use ($owned) {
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

        $medals = array_column(self::All(), null, "Medal_ID");
        $timing = new Timings("score suggestions");
        $scores = [];
        foreach ($counts as $medalId => $owners) {
            if (isset($medals[$medalId])) {
                $scores[$medalId] = self::Score($medals[$medalId], $owners, $playTime);
            }
        }
        arsort($scores);
        $timing->Finish();

        $suggestions = [];
        foreach (array_slice($scores, 0, 20, true) as $medalId => $score) {
            $suggestions[] = ["Medal" => $medalId, "Score" => round($score, 4)];
        }
        return new Response(true, "Success", $suggestions);
    }

    private static function Score($medal, $owners, $playTime)
    {
        $solution = (string)$medal["Solution"];
        $grouping = (string)$medal["Grouping"];

        // the less rare the medal, the easier it is (probably) - so you should go get it
        $score = $owners * pow((float)($medal["Frequency"] ?? 1), 0.9) * 500;

        // if it's an FC it's probably hard, and a PFC even harder
        if (str_contains($solution, "FC")) {
            $score *= 0.7;
        }
        if (str_contains($solution, "PFC")) {
            $score *= 0.6;
        }
        if (str_contains($solution, "Pass any ranked")) {
            $score *= 1.3;
        }

        // a super long solution is gonna be complex, so we push it down a bit
        $score *= 1 / log(max(strlen($solution), 70));

        // a number in the name probably means it's a combo/plays/keys medal, that's just "do you have spare time?"
        if (preg_match('/\d[\d,]*/', $medal["Name"], $match)) {
            $number = min((int)str_replace(",", "", $match[0]), 10000);
            if ($number >= 400) {
                $score *= 1 / (1 + log($number / 400, 12));
            }
        }

        // hush-hush medals are more fun, pack medals are NOT
        if (str_contains($grouping, "Hush")) {
            $score *= 3.3;
        }
        if (str_contains($grouping, "Pack") || str_contains($grouping, "Spotlight")) {
            $score *= 0.2;
        }
        if (str_contains($grouping, "Dedication")) {
            $score *= 0.9;
        }

        if (preg_match('/<star-rating>(\d+)\+?<\/star-rating>/', $solution, $match)) {
            if ((int)$match[1] <= 3) {
                $score *= 6;
            }
            if ((int)$match[1] > 6) {
                $score *= 0.5;
            }
        }

        // TODO: medals for every mode should use their most played one
        $gamemode = $medal["Gamemode"];
        if (!isset($playTime[$gamemode])) {
            $gamemode = "osu";
        }
        return $score * pow($playTime[$gamemode] / 100000, 1.03);
    }

    static function OfUser($userId)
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
