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

    // FindUser and GetUserRulesets at the same time, only works with an id
    static function UserWithRulesets($id, $gamemode = "")
    {
        if (!in_array($gamemode, ["osu", "taiko", "fruits", "mania"], true)) {
            $gamemode = "";
        }
        [$user, $users] = self::GetMany(["/users/" . (int)$id . "/" . $gamemode, "/users?ids[]=" . (int)$id]);
        if ($user !== null) {
            $user["statistics_rulesets"] = $users["users"][0]["statistics_rulesets"] ?? null;
        }
        return $user;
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
        return self::GetMany([$path])[0];
    }

    // all at once, the answers are in the same order as the paths
    private static function GetMany($paths)
    {
        $token = self::Token();
        if ($token === null) {
            return array_fill(0, count($paths), null);
        }

        $timing = new Timings("osu! api");
        $timing->SetDescription(e(implode(", ", $paths)));
        $multi = curl_multi_init();
        $curls = [];
        foreach ($paths as $path) {
            $curl = curl_init("https://osu.ppy.sh/api/v2" . $path);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_TIMEOUT, 15);
            curl_setopt($curl, CURLOPT_HTTPHEADER, ["Accept: application/json", "Authorization: Bearer " . $token]);
            curl_multi_add_handle($multi, $curl);
            $curls[] = $curl;
        }

        do {
            $code = curl_multi_exec($multi, $running);
            if ($running > 0) {
                curl_multi_select($multi);
            }
        } while ($running > 0 && $code == CURLM_OK);
        $timing->Finish();

        // a timeout halfway through still has a 200, only this says it failed
        $failed = [];
        while ($info = curl_multi_info_read($multi)) {
            if ($info["result"] != CURLE_OK) {
                $failed[] = $info["handle"];
            }
        }

        $answers = [];
        foreach ($curls as $i => $curl) {
            $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $body = curl_multi_getcontent($curl);
            curl_multi_remove_handle($multi, $curl);

            if (in_array($curl, $failed, true) || $status != 200) {
                if ($status != 404) {
                    error_log("osu! api: " . $paths[$i] . " answered $status");
                }
                $answers[] = null;
                continue;
            }
            $answers[] = json_decode($body, true);
        }
        return $answers;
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
