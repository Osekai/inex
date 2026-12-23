<?php

namespace App\Home;

use Tirian\Database\Connection;

// translators on the homepage, people get there by linking their weblate account
class Translators
{
    // strings someone needs in a language before they show up for it
    public static int $minimumStrings = 100;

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
}
