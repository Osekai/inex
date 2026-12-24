<?php

namespace App\Osu;

use Tirian\Config\FrameworkConfig;
use Tirian\Debug\Timings;
use Tirian\Plugins\Memcache\Memcache;

// osu! api v2 with the site's own token, everything returns null when osu! has nothing
class Api
{
    private static $token = null;

    // $gamemode is osu, taiko, fruits or mania, empty is their main one
    static function User($id, $gamemode = "")
    {
        return self::Get("/users/" . (int)$id . "/" . $gamemode);
    }

    // by id or username, a name that's only numbers counts as an id
    static function FindUser($idOrName, $gamemode = "")
    {
        $idOrName = trim((string)$idOrName);
        if ($idOrName === "") {
            return null;
        }
        if (!in_array($gamemode, ["osu", "taiko", "fruits", "mania"], true)) {
            $gamemode = "";
        }
        return self::Get("/users/" . rawurlencode($idOrName) . "/" . $gamemode);
    }

    // every mode's statistics, only the many users endpoint has them
    static function GetUserRulesets($id)
    {
        $users = self::Get("/users?ids[]=" . (int)$id);
        return $users["users"][0]["statistics_rulesets"] ?? null;
    }

    static function Search($query)
    {
        $result = self::Get("/search?mode=user&query=" . urlencode($query));
        if ($result === null) {
            return null;
        }
        return $result['user']['data'] ?? [];
    }

    static function Beatmap($id)
    {
        return self::Get("/beatmaps/" . (int)$id);
    }

    static function Beatmapset($id)
    {
        return self::Get("/beatmapsets/" . (int)$id);
    }

    static function BeatmapPack($id)
    {
        return self::Get("/beatmaps/packs/" . rawurlencode($id));
    }

    private static function Get($path)
    {
        $token = self::Token();
        if ($token === null) {
            return null;
        }

        $timing = new Timings("osu! api");
        $timing->SetDescription(e($path));
        $curl = curl_init("https://osu.ppy.sh/api/v2" . $path);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 15);
        curl_setopt($curl, CURLOPT_HTTPHEADER, ["Accept: application/json", "Authorization: Bearer " . $token]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $timing->Finish();

        if ($body === false || $status != 200) {
            if ($status != 404) {
                error_log("osu! api: $path answered $status");
            }
            return null;
        }
        return json_decode($body, true);
    }

    private static function Token()
    {
        if (self::$token !== null) {
            return self::$token;
        }

        // they last a day
        self::$token = Memcache::Layer("osu_access_token", function () {
            $timing = new Timings("osu! token");
            $curl = curl_init("https://osu.ppy.sh/oauth/token");
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_TIMEOUT, 15);
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query([
                "client_id" => FrameworkConfig::Get("OAUTH_CLIENT_ID"),
                "client_secret" => FrameworkConfig::Get("OAUTH_CLIENT_SECRET"),
                "grant_type" => "client_credentials",
                "scope" => "public",
            ]));
            $response = json_decode((string)curl_exec($curl), true);
            $timing->Finish();

            if (!isset($response["access_token"])) {
                error_log("osu! api: no access token, check OAUTH_CLIENT_ID and OAUTH_CLIENT_SECRET");
                return null;
            }
            return $response["access_token"];
        }, 6000);
        return self::$token;
    }
}
