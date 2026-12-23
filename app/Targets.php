<?php

namespace App;

use Tirian\Database\Connection;

// what comments and votes can be on, by table
class Targets
{
    const COMMENTS = ["Medals_Data", "Custom"];
    const VOTES = ["Medals_Beatmaps", "Common_Comments"];

    static function Exists($table, $id)
    {
        if (!ctype_digit((string)$id)) {
            return false;
        }
        if ($table == "Medals_Data") {
            return Medals::Get($id) !== null;
        }
        if ($table == "Medals_Beatmaps") {
            return MedalBeatmaps::GetOne($id) !== null;
        }
        if ($table == "Common_Comments") {
            return Comments::GetOne($id) !== null;
        }
        // these only exist when a medal's solution has a comments-section with that ref
        if ($table == "Custom") {
            $rows = Connection::execSelect(
                "SELECT Medal_ID FROM Medals_Configuration WHERE Solution LIKE ? AND Solution LIKE ?",
                "ss",
                ['%section="Custom"%', '%ref="' . (int)$id . '"%']
            );
            return count($rows) > 0;
        }
        return false;
    }
}
