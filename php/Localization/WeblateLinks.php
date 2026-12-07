<?php

namespace Localization;

use API\Response;
use Database\Connection;
use Database\Session;

// osekai users linking their weblate account so translators get credited
// the weblate side of this is in public/static/weblate-bridge.js
class WeblateLinks
{
    // how long a link code works for
    private static int $codeMinutes = 10;

    // for the settings popup, on every page
    public static function PageData(): array
    {
        $username = null;
        if (Session::LoggedIn()) {
            $username = self::Get(Session::UserData()['id']);
        }

        return [
            "url" => WEBLATE_URL,
            "username" => $username,
        ];
    }

    public static function Get($userId): ?string
    {
        $rows = Connection::execSelect("SELECT `Weblate_Username` FROM `Translations_Weblate_Links` WHERE `User_ID` = ?", "i", [$userId]);
        if (count($rows) == 0) return null;
        return $rows[0]['Weblate_Username'];
    }

    // makes the code the settings popup sends to weblate
    public static function Start(): Response
    {
        if (!Session::LoggedIn()) return new Response(false, "Not logged in");
        if (!\Data\OsekaiUsers::HasPermission("translations.link", true)) return new Response(false, "You can't do that");
        $userId = Session::UserData()['id'];

        // older codes for this user are useless now, expired ones too
        Connection::execOperation("DELETE FROM `Translations_Weblate_Link_Codes` WHERE `User_ID` = ? OR `Created_At` < NOW() - INTERVAL ? MINUTE",
            "ii", [$userId, self::$codeMinutes]);

        $code = Session::generateRandomString(48);
        Connection::execOperation("INSERT INTO `Translations_Weblate_Link_Codes` (`Code`, `User_ID`) VALUES (?, ?)",
            "si", [$code, $userId]);

        return new Response(true, "ok", [
            "Code" => $code,
            "Url" => WEBLATE_URL . "/accounts/profile/?osekai_link=" . $code,
        ]);
    }

    // who's linking, so the bridge can show both accounts before confirming
    public static function Info($code): Response
    {
        $userId = self::CodeUser($code);
        if ($userId === null) return new Response(false, "This link has expired, start again from Osekai");

        $name = (string)$userId;
        $rows = Connection::execSelect("SELECT `Name` FROM `System_Users` WHERE `User_ID` = ?", "i", [$userId]);
        if (count($rows) > 0) {
            $name = $rows[0]['Name'];
        }

        return new Response(true, "ok", [
            "ID" => $userId,
            "Name" => $name,
            "Avatar" => "https://a.ppy.sh/" . $userId,
        ]);
    }

    // the bridge sends the user's own weblate token, we only use it to find out who they are
    public static function Confirm($code, $token, $username): Response
    {
        $userId = self::CodeUser($code);
        if ($userId === null) return new Response(false, "This link has expired, start again from Osekai");

        if (!is_string($token) || !preg_match('/^wlu_[A-Za-z0-9]+$/', $token)) {
            return new Response(false, "Couldn't find your Weblate API token");
        }

        $weblateUsername = self::TokenUsername($token, $username);
        if ($weblateUsername === null) return new Response(false, "Couldn't check your Weblate account");

        // codes are single use
        Connection::execOperation("DELETE FROM `Translations_Weblate_Link_Codes` WHERE `Code` = ?", "s", [$code]);

        // one weblate account per osekai user and the other way round, linking again moves it
        Connection::execOperation("DELETE FROM `Translations_Weblate_Links` WHERE `User_ID` = ? OR `Weblate_Username` = ?",
            "is", [$userId, $weblateUsername]);
        Connection::execOperation("INSERT INTO `Translations_Weblate_Links` (`User_ID`, `Weblate_Username`) VALUES (?, ?)",
            "is", [$userId, $weblateUsername]);

        return new Response(true, "ok", ["Username" => $weblateUsername]);
    }

    public static function Unlink(): Response
    {
        if (!Session::LoggedIn()) return new Response(false, "Not logged in");
        $userId = Session::UserData()['id'];

        Connection::execOperation("DELETE FROM `Translations_Weblate_Links` WHERE `User_ID` = ?", "i", [$userId]);

        return new Response(true, "ok");
    }

    private static function CodeUser($code): ?int
    {
        if (!is_string($code) || $code === "") return null;

        $rows = Connection::execSelect("SELECT `User_ID` FROM `Translations_Weblate_Link_Codes` WHERE `Code` = ? AND `Created_At` >= NOW() - INTERVAL ? MINUTE",
            "si", [$code, self::$codeMinutes]);
        if (count($rows) == 0) return null;
        return (int)$rows[0]['User_ID'];
    }

    // weblate has no "me" endpoint, but listing users only gives you yourself unless you're a weblate admin
    private static function TokenUsername($token, $hint): ?string
    {
        $users = self::WeblateRequest("/api/users/", $token);
        if ($users === null) return null;

        if ($users['count'] == 1) {
            return $users['results'][0]['username'];
        }

        // weblate admins see everyone, so go with the username the bridge read off their profile
        // they can already do anything on weblate, so this is fine
        if (!is_string($hint) || $hint === "") return null;
        $user = self::WeblateRequest("/api/users/" . rawurlencode($hint) . "/", $token);
        if ($user === null) return null;
        return $user['username'];
    }

    private static function WeblateRequest($path, $token): ?array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, WEBLATE_URL . $path);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Token " . $token,
            "Accept: application/json",
        ]);
        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        if ($response === false || $status !== 200) return null;
        return json_decode($response, true);
    }
}
