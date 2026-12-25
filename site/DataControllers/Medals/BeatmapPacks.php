<?php

namespace Site\DataControllers\Medals;

use App\Osu\Api;
use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Plugins\Memcache\Memcache;

// name, link and length of the packs medals need, from osu!
class BeatmapPacks extends DataController
{
    // only the ones that don't have it yet. $log gets a line for each
    static function Fill($log = null)
    {
        $packs = Connection::execSimpleSelect("SELECT DISTINCT Pack_ID FROM Medals_Solutions_Beatmaps_Packs WHERE Maps_Length IS NULL");
        foreach ($packs as $row) {
            $id = $row["Pack_ID"];

            // old packs only had a number, osu! redirects those to the new id
            $pack = null;
            if (!is_numeric($id)) {
                $pack = Api::BeatmapPack($id);
            }
            if ($pack === null) {
                $new = self::NewId($id);
                Connection::execOperation("UPDATE Medals_Solutions_Beatmaps_Packs SET Pack_ID = ? WHERE Pack_ID = ?", "ss", [$new, $id]);
                $id = $new;
                $pack = Api::BeatmapPack($id);
            }
            if ($pack === null) {
                error_log("osu! has no beatmap pack $id");
                continue;
            }

            $length = 0;
            foreach ($pack["beatmapsets"] as $set) {
                $info = Memcache::Layer("beatmapset_" . $set["id"], function () use ($set) {
                    return Api::Beatmapset($set["id"]);
                }, 600);
                $length += $info["beatmaps"][0]["hit_length"] ?? 0;
            }

            Connection::execOperation(
                "UPDATE Medals_Solutions_Beatmaps_Packs SET Name = ?, Link = ?, Maps_Count = ?, Maps_Length = ? WHERE Pack_ID = ?",
                "ssiis",
                [$pack["name"], $pack["url"], count($pack["beatmapsets"]), $length, $id]
            );
            if ($log !== null) {
                $log($id . ": " . $pack["name"]);
            }
        }
    }

    static function GetFor($medalId)
    {
        return new Response(true, "packs", Connection::execSelect("SELECT * FROM Medals_Solutions_Beatmaps_Packs WHERE Medal_ID = ?", "i", [$medalId]));
    }

    private static function NewId($id)
    {
        $url = "https://osu.ppy.sh/beatmaps/packs/";
        $curl = curl_init($url . rawurlencode($id));
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 15);
        curl_exec($curl);
        $final = curl_getinfo($curl, CURLINFO_EFFECTIVE_URL);
        if (!str_starts_with($final, $url)) {
            return $id;
        }
        return rawurldecode(substr($final, strlen($url)));
    }
}
