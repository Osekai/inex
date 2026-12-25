<?php

namespace App;

use Site\DataControllers\Archive\Versions;
use Site\DataControllers\Comments;
use Site\DataControllers\Medals;
use Site\DataControllers\Medals\MedalBeatmaps;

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
            return Medals::Get($id)->success;
        }
        // any id, not everyone with a profile is in our database
        if ($table == "Profiles_Data") {
            return true;
        }
        if ($table == "Archive_Versions") {
            return Versions::Exists($id);
        }
        if ($table == "Medals_Beatmaps") {
            return MedalBeatmaps::Get($id)->success;
        }
        if ($table == "Common_Comments") {
            return Comments::Get($id)->success;
        }
        if ($table == "Custom") {
            return Medals::HasCustomComments($id);
        }
        return false;
    }
}
