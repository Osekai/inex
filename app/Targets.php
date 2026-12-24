<?php

namespace App;

use Tirian\Database\Connection;

// what comments and votes can be on, by table
class Targets
{
    const COMMENTS = ["Medals_Data", "Profiles_Data", "Archive_Versions", "Custom"];
    const VOTES = ["Medals_Beatmaps", "Common_Comments"];

    static function Exists($table, $id)
    {
        if (!ctype_digit((string)$id)) {
            return false;
        }
        if ($table == "Medals_Data") {
            return Medals::Get($id) !== null;
        }
        // any id, not everyone with a profile is in our database
        if ($table == "Profiles_Data") {
            return true;
        }
        if ($table == "Archive_Versions") {
            // unpublished ones only exist for admins
            $rows = Connection::execSelect("SELECT Published FROM Archive_Versions WHERE ID = ?", "i", [$id]);
            return count($rows) > 0 && ($rows[0]["Published"] == 1 || Archive::CanSeeUnpublished());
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
