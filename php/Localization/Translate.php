<?php

namespace Localization;

use API\Response;
use Database\Connection;

// the /translate page, weblate and inex side by side in iframes
class Translate
{
    // lingui id => weblate checksum, so the page can go between the two frames
    public static function Units(): array
    {
        $units = [];
        foreach (Connection::execSimpleSelect("SELECT `Message_ID`, `Checksum` FROM `Translations_Units`") as $row) {
            $units[$row['Message_ID']] = $row['Checksum'];
        }
        return $units;
    }

    // the overlay reports which messages rendered on a page, so /translate knows where to send you for one
    public static function RecordSeen($path, $ids): Response
    {
        if (!Translations::TranslateMode()) {
            return new Response(false, "Not in translate mode");
        }
        if (!is_string($path) || !str_starts_with($path, "/") || strlen($path) > 255) {
            return new Response(false, "Bad path");
        }
        if (!is_array($ids)) {
            return new Response(false, "Bad ids");
        }

        $valid = [];
        foreach ($ids as $id) {
            if (!is_string($id)) continue;
            if (!preg_match('/^[A-Za-z0-9_-]{6}$/', $id)) continue;
            $valid[$id] = true;
        }
        $valid = array_slice(array_keys($valid), 0, 2000);

        if (count($valid) === 0) {
            return new Response(true, "");
        }

        // only ids weblate knows about
        $placeholders = implode(", ", array_fill(0, count($valid), "?"));
        Connection::execOperation(
            "INSERT INTO `Translations_Seen` (`Message_ID`, `Path`)
            SELECT `Message_ID`, ? FROM `Translations_Units` WHERE `Message_ID` IN ($placeholders)
            ON DUPLICATE KEY UPDATE `Last_Seen` = CURRENT_TIMESTAMP",
            "s" . str_repeat("s", count($valid)), array_merge([$path], $valid));

        return new Response(true, "");
    }

    // the page a message was most recently seen on
    public static function FindPath($id): Response
    {
        $rows = Connection::execSelect(
            "SELECT `Path` FROM `Translations_Seen` WHERE `Message_ID` = ? ORDER BY `Last_Seen` DESC LIMIT 1",
            "s", [$id]);

        if (count($rows) === 0) {
            return new Response(false, "Not seen on any page yet");
        }
        return new Response(true, "", $rows[0]['Path']);
    }
}
