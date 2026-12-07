<?php

use Data\Medals\MedalsBeatmaps;
use Database\Connection;

class CheckTargetValidity
{
    public static function Check($target, $id) {
        if ($target == "Medals_Data") {
            $medal = Data\Medals::Get($id);
            if ($medal == null) return false;
        }
        if ($target == "Common_Comments") {
            $medal = Data\Comments::GetOne($id);
            if ($medal == null) return false;
        }
        if ($target == "Medals_Beatmaps") {
            $medal = MedalsBeatmaps::GetOneBeatmap($id);
            if ($medal == null) return false;
        }
        if ($target == "Snapshots_Versions") {
            // Get already hides unpublished ones from non-admins
            if (!Data\Archive::Get($id)->success) return false;
        }
        if ($target == "Custom") {
            // custom sections only exist if a medal solution actually embeds one
            $medal = Connection::execSelect("SELECT Medal_ID FROM Medals_Configuration WHERE Solution LIKE ? AND Solution LIKE ?", "ss", ['%section="Custom"%', '%ref="' . intval($id) . '"%']);
            if (count($medal) == 0) return false;
        }


        return true;
    }
}
