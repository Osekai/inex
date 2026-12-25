<?php

namespace Site\DataControllers\Profiles;

use App\Text;
use Site\DataControllers\Users;
use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Frontend\Markdown;
use Tirian\Permissions;
use Tirian\Plugins\Session\Session;
use Tirian\Services;

class Bio extends DataController
{
    const MAX_LENGTH = 10000;

    // raw markdown, empty string when they haven't written one
    public static function Get($userId)
    {
        $row = Connection::execSelect("SELECT Bio FROM Profiles_Data WHERE User_ID = ?", "i", [$userId]);
        if (count($row) == 0) return new Response(true, "Success", "");
        return new Response(true, "Success", $row[0]['Bio'] ?? "");
    }

    public static function Render($markdown)
    {
        if ($markdown == "") return "";
        $markdown = Text::Clean($markdown);
        return Markdown::Parse($markdown, false, true, true);
    }

    public static function Set($bio): Response
    {
        if (!Session::LoggedIn()) return new Response(false, "Not logged in");
        if (!Permissions::Has("profiles.bio.edit", true)) return new Response(false, "You can't do that");
        $userId = Session::UserID();

        if (!is_string($bio)) return new Response(false, "Invalid bio");
        $bio = Text::Clean($bio);
        if (mb_strlen($bio) > self::MAX_LENGTH) return new Response(false, "Your bio can be at most " . self::MAX_LENGTH . " characters");

        $previous = self::Get($userId)->content;

        // empty clears it
        if ($bio == "") $bio = null;

        Connection::execOperation("INSERT INTO Profiles_Data (User_ID, Bio) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE Bio = VALUES(Bio)", "is", [$userId, $bio]);

        // only worth posting when there's something new to read
        if ($bio !== null && $bio !== $previous) {
            Services::Send("Ampra", "profile-bio", [
                "user" => [
                    "id" => Session::UserID(),
                    "username" => Users::Current()["username"],
                ],
                "bio" => $bio,
                "url" => "/profiles/" . $userId
            ]);
        }

        return new Response(true, "Success", [
            "Bio" => $bio ?? "",
            "Bio_Html" => self::Render($bio ?? "")
        ]);
    }
}
