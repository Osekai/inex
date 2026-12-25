<?php

namespace App;

use Site\AppConfig;
use Tirian\Permissions;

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
}
