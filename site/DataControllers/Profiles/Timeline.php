<?php

namespace Site\DataControllers\Profiles;

use Site\DataControllers\Profiles;
use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Permissions;
use Tirian\Plugins\Session\Session;

class Timeline extends DataController
{
    // osu! came out in 2007, nothing can be earlier than that
    const EARLIEST_DATE = "2007-09-01";

    public static function GetFor($userId): Response
    {
        $entries = Connection::execSelect("SELECT * FROM Profiles_Timeline WHERE User_ID = ? ORDER BY Date ASC", "i", [$userId]);
        return new Response(true, "Success", $entries);
    }

    // shared checks for create + edit, returns an error message or null
    static function Validate($date, $note, $userId)
    {
        $parsed = \DateTime::createFromFormat("Y-m-d", $date);
        if ($parsed === false || $parsed->format("Y-m-d") !== $date) return "Invalid date";
        if ($parsed > new \DateTime()) return "Date can't be in the future";
        if ($date < Timeline::EARLIEST_DATE) return "Date is too far back";

        // can't have done something before the account existed
        $joined = null;
        $row = Connection::execSelect("SELECT Join_Date FROM Rankings_Users WHERE ID = ?", "i", [$userId]);
        if (count($row) > 0) {
            $joined = $row[0]['Join_Date'];
        }

        // not hydrated yet, ask osu instead
        if ($joined === null) {
            $profile = Profiles::Get($userId);
            if ($profile->success) {
                $joined = $profile->content['User']['join_date'] ?? null;
            }
        }

        if ($joined !== null && $date < substr($joined, 0, 10)) return "Date is before your osu! account was created";

        $note = trim($note);
        if ($note == "") return "Note can't be empty";
        if (mb_strlen($note) > 500) return "Note is too long (500 characters max)";

        return null;
    }

    public static function Create($data): Response
    {
        $date = $data['Date'] ?? '';
        $note = $data['Note'] ?? '';
        $mode = $data['Mode'] ?? '';

        if (!Session::LoggedIn()) return new Response(false, "Not logged in");
        if (!Permissions::Has("profiles.timeline.edit", true)) return new Response(false, "You can't do that");
        $userId = Session::UserID();

        $error = Timeline::Validate($date, $note, $userId);
        if ($error !== null) return new Response(false, $error);

        // empty mode means it's not tied to one
        if ($mode == "fruits") $mode = "catch";
        if ($mode == "") $mode = null;
        if ($mode !== null && !in_array($mode, ["osu", "taiko", "catch", "mania"])) return new Response(false, "Invalid gamemode");

        $existing = Connection::execSelect("SELECT ID FROM Profiles_Timeline WHERE User_ID = ? AND Date = ? AND Note = ? AND Mode <=> ?", "isss", [$userId, $date, trim($note), $mode]);
        if (count($existing) > 0) return new Response(false, "You already have this timeline point");

        Connection::execOperation("INSERT INTO Profiles_Timeline (User_ID, Date, Note, Mode) VALUES (?, ?, ?, ?)", "isss", [$userId, $date, trim($note), $mode]);

        return Timeline::GetFor($userId);
    }

    public static function Edit($id, $data): Response
    {
        $date = $data['Date'] ?? '';
        $note = $data['Note'] ?? '';

        if (!Session::LoggedIn()) return new Response(false, "Not logged in");
        if (!Permissions::Has("profiles.timeline.edit", true)) return new Response(false, "You can't do that");
        $userId = Session::UserID();

        if (!is_numeric($id)) return new Response(false, "Invalid timeline point");

        $error = Timeline::Validate($date, $note, $userId);
        if ($error !== null) return new Response(false, $error);

        Connection::execOperation("UPDATE Profiles_Timeline SET Date = ?, Note = ? WHERE ID = ? AND User_ID = ?", "ssii", [$date, trim($note), $id, $userId]);

        return Timeline::GetFor($userId);
    }

    public static function Delete($id): Response
    {
        if (!Session::LoggedIn()) return new Response(false, "Not logged in");
        if (!Permissions::Has("profiles.timeline.edit", true)) return new Response(false, "You can't do that");
        $userId = Session::UserID();

        if (!is_numeric($id)) return new Response(false, "Invalid timeline point");

        Connection::execOperation("DELETE FROM Profiles_Timeline WHERE ID = ? AND User_ID = ?", "ii", [$id, $userId]);

        return Timeline::GetFor($userId);
    }

    public static function ScrubUser($userId): void
    {
        Connection::execOperation("DELETE FROM Profiles_Timeline WHERE User_ID = ?", "i", [$userId]);
    }
}
