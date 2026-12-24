<?php

namespace App;

use Tirian\Database\Connection;
use Tirian\Plugins\WeblateConnector\WeblateProvider;

// what the WeblateConnector plugin needs to know about osekai
class Weblate extends WeblateProvider
{
    function Names($ids)
    {
        if (count($ids) == 0) {
            return [];
        }
        $placeholders = implode(", ", array_fill(0, count($ids), "?"));
        $rows = Connection::execSelect("SELECT `User_ID`, `Name` FROM `System_Users` WHERE `User_ID` IN ($placeholders)",
            str_repeat("i", count($ids)), array_values($ids));

        $names = [];
        foreach ($rows as $row) {
            $names[$row['User_ID']] = $row['Name'];
        }
        return $names;
    }

    function Avatar($id)
    {
        return "https://a.ppy.sh/" . $id;
    }

    // stand-in values for route parameters, pages translators have actually been on are tried before these
    function Examples($pattern)
    {
        if ($pattern === '/medals/{medal}') {
            $rows = Connection::execSimpleSelect("SELECT `Name` FROM `Medals_Data` ORDER BY `Medal_ID` LIMIT 1");
            if (count($rows) > 0) return [rawurlencode($rows[0]['Name'])];
        }
        if ($pattern === '/badges/{badge}') {
            return ["kies_extreme_stats_tournament_winner"];
        }
        if ($pattern === '/profiles/{user}') {
            // someone else's profile, then your own for the owner-only bits
            return ["7562902", "me"];
        }
        if ($pattern === '/rankings/{ranking}') {
            return Rankings::PAGES;
        }
        return [];
    }
}
