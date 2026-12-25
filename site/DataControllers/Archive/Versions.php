<?php

namespace Site\DataControllers\Archive;

use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Plugins\S3\S3;
use Tirian\Permissions;
use App\Archive;
use App\Image\GetImage;
use Tirian\Database\Connection;

class Versions extends DataController
{
    // osu! came out in 2007, nothing can be earlier than that
    const EARLIEST_DATE = "2007-01-01";

    // turns checkbox-y values into 1/0
    static function Flag($value)
    {
        if ($value === true || $value === 1 || $value === "1" || $value === "true" || $value === "on") {
            return 1;
        }
        return 0;
    }

    // shared checks for create + edit, returns [error, cleaned data]
    static function Validate($data)
    {
        $version = trim($data['Version'] ?? "");
        // ends up in the s3 path, so keep it boring
        if (!preg_match('/^[A-Za-z0-9._-]{1,64}$/', $version)) return ["Invalid version (letters, numbers, dots, dashes and underscores only)", null];

        $releaseDate = $data['Release_Date'] ?? "";
        $parsed = \DateTime::createFromFormat("Y-m-d", $releaseDate);
        if ($parsed === false || $parsed->format("Y-m-d") !== $releaseDate) return ["Invalid release date", null];
        if ($releaseDate < Versions::EARLIEST_DATE) return ["Release date is too far back", null];

        $groupId = $data['Group_ID'] ?? "";
        if (!is_numeric($groupId)) return ["Invalid group", null];
        $group = Connection::execSelect("SELECT ID FROM Archive_Groups WHERE ID = ?", "i", [$groupId]);
        if (count($group) == 0) return ["Invalid group", null];

        $archiverId = $data['Meta_Archiver_ID'] ?? "";
        if ($archiverId === "") $archiverId = null;
        if ($archiverId !== null && !is_numeric($archiverId)) return ["Invalid archiver ID", null];

        $video = trim($data['Meta_Video'] ?? "");
        if ($video === "") $video = null;
        if ($video !== null && !preg_match('/^[A-Za-z0-9_-]{6,64}$/', $video)) return ["Invalid video (just the YouTube video ID)", null];

        $name = trim($data['Meta_Name'] ?? "");
        if ($name === "") $name = null;
        if ($name !== null && mb_strlen($name) > 128) return ["Name is too long (128 characters max)", null];

        $description = trim($data['Meta_Description'] ?? "");
        if ($description === "") $description = null;

        $extraInfo = trim($data['Meta_Extra_Info'] ?? "");
        if ($extraInfo === "") $extraInfo = null;

        return [null, [
            "Version" => $version,
            "Release_Date" => $releaseDate,
            "Group_ID" => (int)$groupId,
            "Flag_Auto_Updates" => Versions::Flag($data['Flag_Auto_Updates'] ?? 0),
            "Flag_Requires_Server" => Versions::Flag($data['Flag_Requires_Server'] ?? 0),
            "Meta_Name" => $name,
            "Meta_Archiver_ID" => $archiverId,
            "Meta_Description" => $description,
            "Meta_Extra_Info" => $extraInfo,
            "Meta_Video" => $video,
        ]];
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

        [$version['Changelog'], $version['Changelog_Previous']] = Versions::GetChangelog($version);

        return new Response(true, "Success", $version);
    }

    public static function Exists($id): bool
    {
        // unpublished ones only exist for admins
        $rows = Connection::execSelect("SELECT Published FROM Archive_Versions WHERE ID = ?", "i", [$id]);
        return count($rows) > 0 && ($rows[0]["Published"] == 1 || Archive::CanSeeUnpublished());
    }

    // every official changelog entry back to the previous version we have, that day included
    public static function GetChangelog($version): array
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

    public static function Create($data): Response
    {
        if (!Permissions::Has("archive.admin.version.create")) return new Response(false, "You can't do that");

        [$error, $clean] = Versions::Validate($data);
        if ($error !== null) return new Response(false, $error);

        $existing = Connection::execSelect("SELECT ID FROM Archive_Versions WHERE Version = ?", "s", [$clean['Version']]);
        if (count($existing) > 0) return new Response(false, "That version already exists");

        Connection::execOperation(
            "INSERT INTO Archive_Versions (Version, Release_Date, Group_ID, Flag_Auto_Updates, Flag_Requires_Server, Meta_Name, Meta_Archival_Date, Meta_Archiver_ID, Meta_Description, Meta_Extra_Info, Meta_Video)
             VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?)",
            "ssiiisisss",
            [$clean['Version'], $clean['Release_Date'], $clean['Group_ID'], $clean['Flag_Auto_Updates'], $clean['Flag_Requires_Server'], $clean['Meta_Name'], $clean['Meta_Archiver_ID'], $clean['Meta_Description'], $clean['Meta_Extra_Info'], $clean['Meta_Video']]
        );
        $id = Connection::getConnection()->insert_id;

        return Versions::Get($id);
    }

    public static function EditChangelog($id, $data): Response
    {
        if (!Permissions::Has("archive.admin.version.edit")) return new Response(false, "You can't do that");
        if (!is_numeric($id)) return new Response(false, "Invalid version");

        $current = Connection::execSelect("SELECT ID FROM Archive_Versions WHERE ID = ?", "i", [$id]);
        if (count($current) == 0) return new Response(false, "Version not found");

        $notes = trim($data['Meta_Changelog_Notes'] ?? "");
        if ($notes === "") $notes = null;

        $link = trim($data['Meta_Changelog_Link'] ?? "");
        if ($link === "") $link = null;
        // allows wayback machine copies of osu.ppy.sh too
        if ($link !== null && (mb_strlen($link) > 255 || !preg_match('/^https:\/\/((web\.)?archive\.org\/web\/\d+[a-z_]*\/https?:\/\/)?osu\.ppy\.sh\//', $link))) return new Response(false, "Invalid changelog link (has to be an osu.ppy.sh or Wayback Machine osu.ppy.sh link)");

        Connection::execOperation("UPDATE Archive_Versions SET Meta_Changelog_Notes = ?, Meta_Changelog_Link = ? WHERE ID = ?", "ssi", [$notes, $link, $id]);

        return Versions::Get($id);
    }

    public static function Edit($id, $data): Response
    {
        if (!Permissions::Has("archive.admin.version.edit")) return new Response(false, "You can't do that");
        if (!is_numeric($id)) return new Response(false, "Invalid version");

        $current = Connection::execSelect("SELECT * FROM Archive_Versions WHERE ID = ?", "i", [$id]);
        if (count($current) == 0) return new Response(false, "Version not found");
        $current = $current[0];

        [$error, $clean] = Versions::Validate($data);
        if ($error !== null) return new Response(false, $error);

        $existing = Connection::execSelect("SELECT ID FROM Archive_Versions WHERE Version = ? AND ID != ?", "si", [$clean['Version'], $id]);
        if (count($existing) > 0) return new Response(false, "That version already exists");

        // the download is named after the version, so it has to move with it
        if ($current['Version'] !== $clean['Version'] && $current['File_Format'] != null) {
            if (!Archive::CanUseBucket()) return new Response(false, Archive::NO_BUCKET);

            $oldPath = Archive::DownloadPath($current);
            $newPath = Archive::DownloadPath(["ID" => $id, "Version" => $clean['Version'], "File_Format" => $current['File_Format']]);
            if (S3::Exists($oldPath)) {
                S3::Copy($oldPath, $newPath);
                S3::Delete($oldPath);
            }
        }

        Connection::execOperation(
            "UPDATE Archive_Versions SET Version = ?, Release_Date = ?, Group_ID = ?, Flag_Auto_Updates = ?, Flag_Requires_Server = ?, Meta_Name = ?, Meta_Archiver_ID = ?, Meta_Description = ?, Meta_Extra_Info = ?, Meta_Video = ? WHERE ID = ?",
            "ssiiisisssi",
            [$clean['Version'], $clean['Release_Date'], $clean['Group_ID'], $clean['Flag_Auto_Updates'], $clean['Flag_Requires_Server'], $clean['Meta_Name'], $clean['Meta_Archiver_ID'], $clean['Meta_Description'], $clean['Meta_Extra_Info'], $clean['Meta_Video'], $id]
        );

        return Versions::Get($id);
    }

    // everything from the edit tab in one go, sections are only sent if they changed
    public static function Save($id, $changes): Response
    {
        if (!is_numeric($id)) return new Response(false, "Invalid version");
        if (!is_array($changes)) return new Response(false, "Invalid changes");

        $current = Connection::execSelect("SELECT ID FROM Archive_Versions WHERE ID = ?", "i", [$id]);
        if (count($current) == 0) return new Response(false, "Version not found");

        $screenshots = $changes['screenshots'] ?? null;
        $mirrors = $changes['mirrors'] ?? null;

        // check everything that touches s3 before the transaction starts
        $removedScreenshots = [];
        if ($screenshots !== null) {
            if (!Permissions::Has("archive.admin.version.screenshots")) return new Response(false, "You can't do that");
            if (!is_array($screenshots['order'] ?? null) || !is_array($screenshots['removed'] ?? null)) return new Response(false, "Invalid screenshots");

            foreach ($screenshots['removed'] as $screenshotId) {
                if (!is_numeric($screenshotId)) return new Response(false, "Invalid screenshot");
                $screenshot = Connection::execSelect("SELECT * FROM Archive_Versions_Screenshots WHERE ID = ? AND Version_ID = ?", "ii", [$screenshotId, $id]);
                if (count($screenshot) == 0) return new Response(false, "Screenshot not found");
                $removedScreenshots[] = $screenshot[0];
            }
            if (count($removedScreenshots) > 0 && !Archive::CanUseBucket()) return new Response(false, Archive::NO_BUCKET);
            foreach ($screenshots['order'] as $screenshot) {
                if (!is_numeric($screenshot['ID'] ?? null)) return new Response(false, "Invalid screenshot");
                [$error] = Screenshots::ValidateGameScreen($screenshot['Game_Screen'] ?? "");
                if ($error !== null) return new Response(false, $error);
            }
        }

        if ($mirrors !== null) {
            if (!Permissions::Has("archive.admin.version.edit")) return new Response(false, "You can't do that");
            if (!is_array($mirrors['added'] ?? null) || !is_array($mirrors['removed'] ?? null)) return new Response(false, "Invalid mirrors");

            foreach ($mirrors['removed'] as $mirrorId) {
                if (!is_numeric($mirrorId)) return new Response(false, "Invalid mirror");
                $mirror = Connection::execSelect("SELECT ID FROM Archive_Versions_Download_Mirrors WHERE ID = ? AND Version_ID = ?", "ii", [$mirrorId, $id]);
                if (count($mirror) == 0) return new Response(false, "Mirror not found");
            }
        }

        $db = Connection::getConnection();
        $db->begin_transaction();

        if (isset($changes['changelog'])) {
            $resp = Versions::EditChangelog($id, $changes['changelog']);
            if (!$resp->success) {
                $db->rollback();
                return $resp;
            }
        }

        if ($screenshots !== null) {
            foreach ($removedScreenshots as $screenshot) {
                Connection::execOperation("DELETE FROM Archive_Versions_Screenshots WHERE ID = ?", "i", [$screenshot['ID']]);
            }
            $order = 0;
            foreach ($screenshots['order'] as $screenshot) {
                [, $gameScreen] = Screenshots::ValidateGameScreen($screenshot['Game_Screen'] ?? "");
                Connection::execOperation("UPDATE Archive_Versions_Screenshots SET Game_Screen = ?, `Order` = ? WHERE ID = ? AND Version_ID = ?", "siii", [$gameScreen, $order, $screenshot['ID'], $id]);
                $order++;
            }
        }

        if ($mirrors !== null) {
            foreach ($mirrors['removed'] as $mirrorId) {
                Connection::execOperation("DELETE FROM Archive_Versions_Download_Mirrors WHERE ID = ?", "i", [$mirrorId]);
            }
            foreach ($mirrors['added'] as $mirror) {
                $resp = Mirrors::Create(["Version_ID" => $id, "Name" => $mirror['Name'] ?? "", "URL" => $mirror['URL'] ?? ""]);
                if (!$resp->success) {
                    $db->rollback();
                    return $resp;
                }
            }
        }

        // last, a rename moves the download on s3 and nothing after it can fail
        if (isset($changes['details'])) {
            $resp = Versions::Edit($id, $changes['details']);
            if (!$resp->success) {
                $db->rollback();
                return $resp;
            }
        }

        $db->commit();

        // after the commit, a rollback can't bring files back
        foreach ($removedScreenshots as $screenshot) {
            Screenshots::DeleteFiles($screenshot);
        }

        return Versions::Get($id);
    }

    // the browser uploads the zip straight to r2 with this url, then calls FinishUpload
    public static function StartUpload($id, $name): Response
    {
        if (!Permissions::Has("archive.admin.version.upload")) return new Response(false, "You can't do that");
        if (!is_numeric($id)) return new Response(false, "Invalid version");

        $version = Connection::execSelect("SELECT * FROM Archive_Versions WHERE ID = ?", "i", [$id]);
        if (count($version) == 0) return new Response(false, "Version not found");
        $version = $version[0];

        if (strtolower(pathinfo($name ?? "", PATHINFO_EXTENSION)) !== "zip") return new Response(false, "Versions have to be uploaded as a .zip");

        if (!Archive::CanUseBucket()) return new Response(false, Archive::NO_BUCKET);

        return new Response(true, "Success", [
            "Url" => S3::PresignPut(Archive::DownloadPath($version, "zip"), "application/zip")
        ]);
    }

    public static function FinishUpload($id): Response
    {
        if (!Permissions::Has("archive.admin.version.upload")) return new Response(false, "You can't do that");
        if (!is_numeric($id)) return new Response(false, "Invalid version");

        $version = Connection::execSelect("SELECT * FROM Archive_Versions WHERE ID = ?", "i", [$id]);
        if (count($version) == 0) return new Response(false, "Version not found");
        $version = $version[0];

        if (!Archive::CanUseBucket()) return new Response(false, Archive::NO_BUCKET);

        // trust the bucket, not the client
        $size = S3::Size(Archive::DownloadPath($version, "zip"));
        if ($size === null) return new Response(false, "Upload didn't reach the bucket");

        Connection::execOperation("UPDATE Archive_Versions SET File_Format = ?, File_Size = ? WHERE ID = ?", "sii", ["zip", $size, $id]);

        return Versions::Get($id);
    }

    public static function Publish($id, $published): Response
    {
        if (!Permissions::Has("archive.admin.version.publish")) return new Response(false, "You can't do that");
        if (!is_numeric($id)) return new Response(false, "Invalid version");

        $published = Versions::Flag($published);
        Connection::execOperation("UPDATE Archive_Versions SET Published = ? WHERE ID = ?", "ii", [$published, $id]);

        return Versions::Get($id);
    }

    public static function Delete($id): Response
    {
        if (!Permissions::Has("archive.admin.version.delete")) return new Response(false, "You can't do that");
        if (!is_numeric($id)) return new Response(false, "Invalid version");

        $version = Connection::execSelect("SELECT * FROM Archive_Versions WHERE ID = ?", "i", [$id]);
        if (count($version) == 0) return new Response(false, "Version not found");
        $version = $version[0];

        // done file by file, S3::deleteFolder bails on anything over 10 items
        $screenshots = Connection::execSelect("SELECT * FROM Archive_Versions_Screenshots WHERE Version_ID = ?", "i", [$id]);
        if ((count($screenshots) > 0 || $version['File_Format'] != null) && !Archive::CanUseBucket()) return new Response(false, Archive::NO_BUCKET);
        foreach ($screenshots as $screenshot) {
            Screenshots::DeleteFiles($screenshot);
        }
        if ($version['File_Format'] != null) {
            S3::Delete(Archive::DownloadPath($version));
        }

        // votes first, they're found through the comments (same as Eclipse.Profiles)
        Connection::execOperation("DELETE FROM Common_Votes WHERE Target_Table = 'Common_Comments' AND Target_ID IN (SELECT ID FROM Common_Comments WHERE Target_Table = 'Archive_Versions' AND Target_ID = ?)", "i", [$id]);
        Connection::execOperation("DELETE FROM Common_Comments WHERE Target_Table = 'Archive_Versions' AND Target_ID = ?", "i", [$id]);
        Connection::execOperation("DELETE FROM Archive_Versions_Screenshots WHERE Version_ID = ?", "i", [$id]);
        Connection::execOperation("DELETE FROM Archive_Versions_Download_Mirrors WHERE Version_ID = ?", "i", [$id]);
        Connection::execOperation("DELETE FROM Archive_Versions WHERE ID = ?", "i", [$id]);

        return new Response(true, "Deleted");
    }

    // the version stays, it just doesn't say who archived it
    public static function ScrubUser($userId): void
    {
        Connection::execOperation("UPDATE Archive_Versions SET Meta_Archiver_ID = NULL WHERE Meta_Archiver_ID = ?", "i", [$userId]);
    }
}
