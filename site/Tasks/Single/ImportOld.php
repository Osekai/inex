<?php

namespace Site\Tasks\Single;

use RuntimeException;
use Site\AppConfig;
use Tirian\Config\FrameworkConfig;
use Tirian\Database\Connection;
use Tirian\Task;

// copies the old site's database (OLD_DB_NAME in .env, on the same server), which is only ever read
// tables that already have rows are skipped, so it can run again when a ported page brings new ones
class ImportOld extends Task
{
    // the same on both sides, new pages add theirs here
    const TABLES = [
        "Medals_Data",
        "Medals_Configuration",
        "Medals_Beatmaps",
        "Medals_Favourites",
        "Medals_Solutions_Mods",
        "Medals_Solutions_Beatmaps_Packs",
        "Beatmaps_Data",
        "Beatmaps_Packs",
        "Common_Comments",
        "Common_Votes",
        "Common_Mods",
        "Common_Countries",
        "Notifications",
        "System_Alerts",
        "System_Users",
        "Rankings_Users",
        "Rankings_Users_Medals",
        "Rankings_Updates",
        "Badges_Data",
        "Badges_Users",
        "Home_Donations",
        "Tirian_Weblate_Links",
        "Tirian_Weblate_Contributions",
        "Tirian_Weblate_Units",
        "Tirian_Weblate_Seen",
        "Archive_Versions",
        "Archive_Groups",
        "Archive_Versions_Screenshots",
        "Archive_Versions_Download_Mirrors",
        "Archive_Submissions",
        "Archive_Featured",
        "Archive_Changelog",
        "UserFeedback_Bug",
        "UserFeedback_Feedback",
        "Profiles_Data",
        "Profiles_Goals",
        "Profiles_Timeline",
        "Profiles_Banners",
        "Profiles_Banners_Themes",
        "Profiles_Visits",
    ];

    // the ones that had another name on the old site
    const OLD_NAMES = [
        "Tirian_Weblate_Links" => "Translations_Weblate_Links",
        "Tirian_Weblate_Contributions" => "Translations_Weblate_Contributions",
        "Tirian_Weblate_Units" => "Translations_Units",
        "Tirian_Weblate_Seen" => "Translations_Seen",
        "Archive_Versions" => "Snapshots_Versions",
        "Archive_Groups" => "Snapshots_Groups",
        "Archive_Versions_Screenshots" => "Snapshots_Versions_Screenshots",
        "Archive_Versions_Download_Mirrors" => "Snapshots_Versions_Download_Mirrors",
        "Archive_Submissions" => "Snapshots_Submissions",
        "Archive_Featured" => "Snapshots_Featured",
        "Archive_Changelog" => "Snapshots_Changelog",
    ];

    // new column => old column
    const OLD_COLUMNS = [
        "Notifications" => ["Ref_Archive" => "Ref_Snapshots"],
    ];

    // big enough that filling it with its indexes on takes forever, so they come off and go back after
    // same as in the Users migration
    const LATE_INDEXES = [
        "Rankings_Users_Medals" => [
            "idx_medal_id" => "Medal_ID",
            "idx_achieved_at" => "Achieved_At",
            "idx_user_achieved_at" => "User_ID, Achieved_At",
            "idx_achieved_at_user" => "Achieved_At, User_ID",
            "idx_medal_achieved" => "Medal_ID, Achieved_At",
        ],
    ];

    private $old = "";

    function Run()
    {
        $this->old = AppConfig::Get("OLD_DB_NAME");
        if ($this->old == "") {
            throw new RuntimeException("Set OLD_DB_NAME in .env first");
        }
        if ($this->old == FrameworkConfig::Get("DB_NAME")) {
            throw new RuntimeException("OLD_DB_NAME and DB_NAME are the same database");
        }

        foreach (self::TABLES as $table) {
            $this->Copy($table);
        }
        // comments say which table they're on
        Connection::execSimpleOperation("UPDATE Common_Comments SET Target_Table = 'Archive_Versions' WHERE Target_Table = 'Snapshots_Versions'");
        $this->Roles();
        $this->Sessions();
    }

    private function Copy($table)
    {
        if (count(Connection::execSimpleSelect("SELECT 1 FROM `$table` LIMIT 1")) > 0) {
            $this->Log($table . ": has rows already, skipped");
            // the last run can have stopped before they were back
            $this->AddIndexes($table);
            return;
        }

        $oldTable = self::OLD_NAMES[$table] ?? $table;
        $new = $this->Columns(FrameworkConfig::Get("DB_NAME"), $table);
        $old = $this->Columns($this->old, $oldTable);
        if (count($old) == 0) {
            throw new RuntimeException($this->old . " has no " . $oldTable . ", or DB_USER can't read it");
        }

        $columns = [];
        $oldColumns = [];
        foreach ($old as $oldName => $type) {
            $name = $oldName;
            $renamed = array_search($oldName, self::OLD_COLUMNS[$table] ?? []);
            if ($renamed !== false) {
                $name = $renamed;
            }
            if (!isset($new[$name])) {
                throw new RuntimeException("$table.$name isn't in the new database, add it to the migration");
            }
            if ($new[$name] != $type) {
                $this->Log("$table.$name was $type, it's " . $new[$name] . " here");
            }
            $columns[] = "`" . $name . "`";
            $oldColumns[] = "`" . $oldName . "`";
        }

        $list = implode(", ", $columns);
        $oldList = implode(", ", $oldColumns);
        $order = "";
        if (isset(self::LATE_INDEXES[$table])) {
            $this->DropIndexes($table);
            // the order they're stored in, anything else moves rows around all the time
            $order = " ORDER BY User_ID, Medal_ID";
        }
        Connection::execSimpleOperation("INSERT INTO `$table` ($list) SELECT $oldList FROM `" . $this->old . "`.`$oldTable`" . $order);
        $rows = Connection::execSimpleSelect("SELECT COUNT(*) AS Count FROM `$table`");
        $this->Log($table . ": " . $rows[0]["Count"]);
        $this->AddIndexes($table);
    }

    private function DropIndexes($table)
    {
        $existing = $this->Indexes($table);
        foreach (self::LATE_INDEXES[$table] as $name => $columns) {
            if (in_array($name, $existing)) {
                Connection::execSimpleOperation("ALTER TABLE `$table` DROP INDEX `$name`");
            }
        }
    }

    // only the missing ones. one at a time, together they need a lot more temporary space
    private function AddIndexes($table)
    {
        $existing = $this->Indexes($table);
        foreach (self::LATE_INDEXES[$table] ?? [] as $name => $columns) {
            if (!in_array($name, $existing)) {
                $this->Log("$table: adding index $name");
                Connection::execSimpleOperation("ALTER TABLE `$table` ADD INDEX `$name` ($columns)");
            }
        }
    }

    private function Indexes($table)
    {
        $rows = Connection::execSelect(
            "SELECT DISTINCT INDEX_NAME AS Name FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?",
            "ss",
            [FrameworkConfig::Get("DB_NAME"), $table]
        );
        return array_column($rows, "Name");
    }

    private function Columns($database, $table)
    {
        $rows = Connection::execSelect(
            "SELECT COLUMN_NAME AS Name, COLUMN_TYPE AS Type FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?",
            "ss",
            [$database, $table]
        );
        $columns = [];
        foreach ($rows as $row) {
            // int(4) and int(11) hold the same numbers
            $columns[$row["Name"]] = preg_replace('/int\(\d+\)/', "int", $row["Type"]);
        }
        return $columns;
    }

    // SuperAdmin and Banned come from the Roles plugin, these are the site's own
    private function Roles()
    {
        $ids = [];
        foreach (Connection::execSimpleSelect("SELECT * FROM `" . $this->old . "`.System_Roles_Roles ORDER BY ID") as $role) {
            // "Supporter : Tier 1" is SupporterTier1
            $key = preg_replace('/[^A-Za-z0-9]/', "", ucwords($role["Name_Long"]));
            $rows = Connection::execSelect("SELECT ID FROM Tirian_Roles WHERE `Key` = ?", "s", [$key]);
            if (count($rows) > 0) {
                $ids[$role["ID"]] = $rows[0]["ID"];
                continue;
            }
            Connection::execOperation(
                "INSERT INTO Tirian_Roles (`Key`, Name, Short_Name, Colour, Permissions, Blocked_Permissions) VALUES (?, ?, ?, ?, ?, ?)",
                "ssssss",
                [$key, $role["Name_Long"], $role["Name_Short"], $role["Colour"], $this->Permissions($role["Permissions"]), $this->Permissions($role["Blocked_Permissions"])]
            );
            $ids[$role["ID"]] = Connection::getLastInsertId();
            $this->Log("Role " . $key);
        }

        $count = 0;
        foreach (Connection::execSimpleSelect("SELECT * FROM `" . $this->old . "`.System_Roles_Assignments") as $row) {
            if (!isset($ids[$row["Role_ID"]])) {
                continue;
            }
            Connection::execOperation(
                "INSERT IGNORE INTO Tirian_Role_Assignments (User_ID, Role_ID, Date) VALUES (?, ?, NOW())",
                "ii",
                [$row["User_ID"], $ids[$row["Role_ID"]]]
            );
            $count++;
        }
        $this->Log("Role assignments: " . $count);
    }

    // snapshots.* is archive.* now
    private function Permissions($json)
    {
        return str_replace('"snapshots.', '"archive.', $json ?? "[]");
    }

    // the cookies people have keep working, only the hash of the key is stored now
    private function Sessions()
    {
        $now = date("Y-m-d H:i:s");
        $expires = date("Y-m-d H:i:s", time() + FrameworkConfig::Get("SESSION_LIFETIME"));

        $insert = Connection::getConnection()->prepare("INSERT IGNORE INTO Tirian_Sessions (`Key`, User_ID, Csrf, Date, Expires) VALUES (?, ?, ?, ?, ?)");
        $count = 0;
        foreach (Connection::execSimpleSelect("SELECT `Key`, User_ID FROM `" . $this->old . "`.System_Sessions WHERE CHAR_LENGTH(`Key`) = 64 AND User_ID IS NOT NULL") as $row) {
            $insert->execute([hash("sha256", $row["Key"]), $row["User_ID"], bin2hex(random_bytes(32)), $now, $expires]);
            $count++;
        }
        $this->Log("Sessions: " . $count);
    }
}
