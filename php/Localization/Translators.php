<?php

namespace Localization;

use Database\Connection;

// translators on the homepage, people get there by linking their weblate account (WeblateLinks)
class Translators
{
    // strings someone needs in a language before they show up for it
    public static int $minimumStrings = 100;

    // translation changed, translation added, suggestion accepted
    private static array $actions = [2, 5, 7];

    // pulls new changes from the whole weblate project, both components
    public static function Sync(): int
    {
        if (WEBLATE_TOKEN == null) {
            throw new \Exception("WEBLATE_TOKEN isn't set");
        }

        $url = WEBLATE_URL . "/api/projects/" . WEBLATE_PROJECT . "/changes/?page_size=1000";
        foreach (self::$actions as $action) {
            $url .= "&action=" . $action;
        }

        // only what's new since last time, first run gets everything
        $rows = Connection::execSelect("SELECT MAX(`Last_Change`) AS `Last` FROM `Translations_Weblate_Contributions`", "", []);
        if (count($rows) > 0 && $rows[0]['Last'] !== null) {
            $url .= "&timestamp_after=" . rawurlencode(gmdate("Y-m-d\TH:i:s\Z", strtotime($rows[0]['Last'] . " UTC")));
        }

        $count = 0;

        while ($url !== null) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "Authorization: Token " . WEBLATE_TOKEN,
                "Accept: application/json",
            ]);
            $response = curl_exec($ch);
            $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

            if ($response === false || $status !== 200) {
                throw new \Exception("weblate changes request failed ($status): " . curl_error($ch));
            }

            $data = json_decode($response, true);

            foreach ($data["results"] as $change) {
                // author is who wrote it, so accepted suggestions go to whoever suggested them
                if ($change["author"] === null || $change["unit"] === null || $change["translation"] === null) continue;

                $username = self::UrlEnd($change["author"]);
                $language = self::UrlEnd($change["translation"]);

                // edits to the english source aren't translating
                if ($language === Translations::$sourceLocale) continue;

                // bulk state changes (marking as translated etc) keep the same text, that's not translating either
                if (($change["target"] ?? "") === ($change["old"] ?? "")) continue;

                Connection::execOperation(
                    "INSERT INTO `Translations_Weblate_Contributions` (`Weblate_Username`, `Unit_ID`, `Language`, `Last_Change`) VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE `Last_Change` = GREATEST(`Last_Change`, VALUES(`Last_Change`))",
                    "siss", [$username, (int)self::UrlEnd($change["unit"]), $language, gmdate("Y-m-d H:i:s", strtotime($change["timestamp"]))]);

                $count++;
            }

            // weblate hands back http links for next
            $url = $data["next"];
            if ($url !== null) {
                $url = str_replace("http://", "https://", $url);
            }
        }

        return $count;
    }

    // linked translators grouped by language, most strings first
    public static function Grouped(): array
    {
        $rows = Connection::execSelect(
            "SELECT `c`.`Language`, `l`.`User_ID`, `l`.`Weblate_Username`, `u`.`Name`, COUNT(*) AS `Strings`
            FROM `Translations_Weblate_Contributions` `c`
            JOIN `Translations_Weblate_Links` `l` ON `l`.`Weblate_Username` = `c`.`Weblate_Username`
            LEFT JOIN `System_Users` `u` ON `u`.`User_ID` = `l`.`User_ID`
            GROUP BY `c`.`Language`, `l`.`User_ID`, `l`.`Weblate_Username`, `u`.`Name`
            HAVING `Strings` >= ?
            ORDER BY `c`.`Language`, `Strings` DESC",
            "i", [self::$minimumStrings]);

        $languages = [];
        foreach ($rows as $row) {
            $languages[$row['Language']][] = $row;
        }

        return $languages;
    }

    // last bit of a weblate api url, like the username in /api/users/name/
    private static function UrlEnd($url): string
    {
        return rawurldecode(basename(rtrim(parse_url($url, PHP_URL_PATH), "/")));
    }
}
