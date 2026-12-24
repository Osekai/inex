<?php

namespace App;

use Tirian\API\Response;
use Site\AppConfig;
use Tirian\Permissions;
use Tirian\Database\Connection;
use App\Image\GetImage;

class Archive
{
    const NO_BUCKET = "File storage isn't set up on this server (USE_S3 is off)";

    // uploading, renaming and deleting need the bucket, check it before anything in the database changes
    public static function CanUseBucket(): bool
    {
        return (bool)AppConfig::Get("USE_S3");
    }

    // downloads and images are public, they only need the bucket's address
    public static function Url($path): string
    {
        $base = AppConfig::Get("S3_URL_PATH");
        if ($base == "") $base = "https://s3.osekai.net/";
        return $base . $path;
    }

    public static function DownloadPath($version, $format = null): string
    {
        if ($format == null) {
            $format = $version['File_Format'];
        }
        return "version/" . $version['ID'] . "/" . $version['Version'] . "." . $format;
    }

    // a couple of old versions have stray spaces or an osu! prefix
    static function CleanVersion($version)
    {
        $version = trim($version);
        if (str_starts_with($version, "osu!")) {
            $version = substr($version, 4);
        }
        return $version;
    }

    // admins see unpublished versions, everyone else doesn't know they exist
    public static function CanSeeUnpublished(): bool
    {
        return Permissions::Has("archive.admin");
    }

    public static function GetGroups(): Response
    {
        $groups = Connection::execSimpleSelect("SELECT * FROM Archive_Groups ORDER BY `Order` ASC");
        return new Response(true, "Success", $groups);
    }

    public static function GetAll(): Response
    {
        $published = "WHERE v.Published = 1";
        if (Archive::CanSeeUnpublished()) {
            $published = "";
        }

        $versions = Connection::execSimpleSelect("
            SELECT v.ID, v.Version, v.Release_Date, v.Group_ID, v.Published, v.Meta_Name, v.Meta_Archival_Date, v.Meta_Archiver_ID,
                   v.Analytics_Views, v.Analytics_Downloads, u.Name AS Archiver_Name,
                   (SELECT s.ID FROM Archive_Versions_Screenshots s WHERE s.Version_ID = v.ID ORDER BY s.`Order` ASC LIMIT 1) AS Thumbnail_ID
            FROM Archive_Versions v
            LEFT JOIN Rankings_Users u ON u.ID = v.Meta_Archiver_ID
            $published
            ORDER BY v.Release_Date DESC
        ");

        foreach ($versions as &$version) {
            $version['Thumbnail'] = null;
            if ($version['Thumbnail_ID'] != null) {
                $version['Thumbnail'] = GetImage::ArchiveScreenshot("thumb", $version['Thumbnail_ID'], $version['ID']);
            }
        }
        unset($version);

        return new Response(true, "Success", $versions);
    }

    public static function Get($id): Response
    {
        if (!is_numeric($id)) return new Response(false, "Invalid version");

        $version = Connection::execSelect("SELECT v.*, u.Name AS Archiver_Name FROM Archive_Versions v LEFT JOIN Rankings_Users u ON u.ID = v.Meta_Archiver_ID WHERE v.ID = ?", "i", [$id]);
        if (count($version) == 0) return new Response(false, "Version not found");
        $version = $version[0];
        if ($version['Published'] != 1 && !Archive::CanSeeUnpublished()) return new Response(false, "Version not found");

        $screenshots = Connection::execSelect("SELECT * FROM Archive_Versions_Screenshots WHERE Version_ID = ? ORDER BY `Order` ASC", "i", [$id]);
        foreach ($screenshots as &$screenshot) {
            $screenshot['Thumb'] = GetImage::ArchiveScreenshotObject("thumb", $screenshot);
            $screenshot['Full'] = GetImage::ArchiveScreenshotObject("full", $screenshot);
        }
        unset($screenshot);

        $version['Screenshots'] = $screenshots;
        $version['Mirrors'] = Connection::execSelect("SELECT * FROM Archive_Versions_Download_Mirrors WHERE Version_ID = ? ORDER BY ID ASC", "i", [$id]);
        $version['Download'] = null;
        if ($version['File_Format'] != null) {
            $version['Download'] = Archive::Url(Archive::DownloadPath($version));
        }

        [$version['Changelog'], $version['Changelog_Previous']] = Archive::Changelog($version);

        return new Response(true, "Success", $version);
    }

    // every official changelog entry back to the previous version we have, that day included
    public static function Changelog($version): array
    {
        $publishedOnly = "AND Published = 1";
        if (Archive::CanSeeUnpublished()) $publishedOnly = "";

        $previous = Connection::execSelect(
            "SELECT ID, Version, Release_Date, Meta_Name FROM Archive_Versions
             WHERE (Release_Date < ? OR (Release_Date = ? AND ID < ?)) $publishedOnly
             ORDER BY Release_Date DESC, ID DESC LIMIT 1",
            "ssi",
            [$version['Release_Date'], $version['Release_Date'], $version['ID']]
        );

        if (count($previous) == 0) {
            $entries = Connection::execSelect(
                "SELECT * FROM Archive_Changelog WHERE Branch = 'master' AND Date <= ? ORDER BY Date DESC, ID DESC",
                "s",
                [$version['Release_Date']]
            );
            return [$entries, null];
        }

        $previous = $previous[0];
        $entries = Connection::execSelect(
            "SELECT * FROM Archive_Changelog WHERE Branch = 'master' AND Date <= ? AND Date >= ? ORDER BY Date DESC, ID DESC",
            "ss",
            [$version['Release_Date'], $previous['Release_Date']]
        );
        return [$entries, $previous];
    }

    // same as eclipse, just a counter
    public static function Record($id, $type): Response
    {
        if (!is_numeric($id)) return new Response(false, "Invalid version");

        // unpublished ones are only being looked at by admins, don't count those
        if ($type == "view") {
            Connection::execOperation("UPDATE Archive_Versions SET Analytics_Views = Analytics_Views + 1 WHERE ID = ? AND Published = 1", "i", [$id]);
        } else if ($type == "download") {
            Connection::execOperation("UPDATE Archive_Versions SET Analytics_Downloads = Analytics_Downloads + 1 WHERE ID = ? AND Published = 1", "i", [$id]);
        } else {
            return new Response(false, "Invalid type");
        }

        return new Response(true, "ok");
    }
}
