<?php

namespace App;

use App\Osu\Api;
use Tirian\Database\Connection;

class Beatmaps
{
    // from the database, or osu! when it's new here. null when it doesn't exist
    static function Get($id)
    {
        $rows = Connection::execSelect("SELECT * FROM Beatmaps_Data WHERE Beatmap_ID = ?", "i", [$id]);
        if (count($rows) > 0) {
            return $rows[0];
        }

        $data = Api::Beatmap($id);
        if ($data === null) {
            return null;
        }
        $gamemode = $data["mode"];
        if ($gamemode == "fruits") {
            $gamemode = "catch";
        }
        return [
            "Beatmap_ID" => $data["id"],
            "Beatmapset_ID" => $data["beatmapset_id"],
            "Mapper_ID" => $data["user_id"],
            "Gamemode" => $gamemode,
            "Song_Title" => $data["beatmapset"]["title"],
            "Song_Artist" => $data["beatmapset"]["artist"],
            "Mapper_Name" => $data["beatmapset"]["creator"],
            "Difficulty_Rating" => $data["difficulty_rating"],
            "Difficulty_Name" => $data["version"],
            "Download_Unavailable" => 0,
            "Status" => $data["beatmapset"]["status"],
        ];
    }

    static function Store($beatmap)
    {
        Connection::execOperation(
            "REPLACE INTO Beatmaps_Data (Beatmap_ID, Beatmapset_ID, Mapper_ID, Gamemode, Song_Title, Song_Artist, Mapper_Name, Difficulty_Rating, Difficulty_Name, Download_Unavailable, Status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            "iiissssdsis",
            [
                $beatmap["Beatmap_ID"],
                $beatmap["Beatmapset_ID"],
                $beatmap["Mapper_ID"],
                $beatmap["Gamemode"],
                // osu! allows longer ones than the columns
                mb_substr($beatmap["Song_Title"], 0, 80),
                mb_substr($beatmap["Song_Artist"], 0, 80),
                $beatmap["Mapper_Name"],
                $beatmap["Difficulty_Rating"],
                mb_substr($beatmap["Difficulty_Name"], 0, 80),
                $beatmap["Download_Unavailable"],
                $beatmap["Status"],
            ]
        );
    }
}
