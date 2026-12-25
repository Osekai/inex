<?php

namespace Site\DataControllers\Profiles;

use Site\DataControllers\Profiles;
use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Permissions;
use Tirian\Plugins\Session\Session;

class Goals extends DataController
{
    // for types without their own Max
    const DEFAULT_MAX = 10000000000000;

    // every goal type lives here, add new ones to this list
    // api gets the user + that mode's statistics
    // rankings gets the Rankings_Users row + the column suffix (Standard, Taiko, Catch, Mania)
    static function Types(): array
    {
        return [
            "pp" => [
                "Name" => "PP",
                "Icon" => "osekai-goals-pp",
                "Lower_Is_Better" => false,
                "Max" => 1000000,
                "api" => function ($user, $stats) {
                    return $stats['pp'] ?? null;
                },
                "rankings" => function ($row, $mode) {
                    return $row['PP_' . $mode] ?? null;
                },
            ],
            "rank" => [
                "Name" => trText("Global Rank"),
                "Icon" => "osekai-goals-rank",
                "Lower_Is_Better" => true,
                "Max" => 100000000,
                "api" => function ($user, $stats) {
                    return $stats['global_rank'] ?? null;
                },
                "rankings" => function ($row, $mode) {
                    return $row['Rank_Global_' . $mode] ?? null;
                },
            ],
            "country-rank" => [
                "Name" => trText("Country Rank"),
                "Icon" => "osekai-goals-country-rank",
                "Lower_Is_Better" => true,
                "Max" => 10000000,
                "api" => function ($user, $stats, $mode) {
                    // the per mode stats don't have country rank, only the mode the profile was fetched for does
                    if ($mode !== null && $mode !== ($user['Statistics_Mode'] ?? null)) return null;
                    return $user['statistics']['country_rank'] ?? null;
                },
                "rankings" => null, // osu doesn't send it in bulk, so it's not in the table
            ],
            "medals" => [
                "Name" => trText("Medals"),
                "Icon" => "osekai-goals-medals",
                "Lower_Is_Better" => false,
                "Max" => 10000,
                "Per_Mode" => false,
                "api" => function ($user, $stats) {
                    return count($user['user_achievements'] ?? []);
                },
                "rankings" => function ($row, $mode) {
                    return $row['Count_Medals'] ?? null;
                },
            ],
            "medals-percent" => [
                "Name" => trText("% Medals"),
                "Icon" => "osekai-goals-medals",
                "Lower_Is_Better" => false,
                "Max" => 100,
                "Per_Mode" => false,
                "api" => function ($user, $stats) {
                    $total = Goals::TotalMedals();
                    if ($total == 0) return null;
                    return round(count($user['user_achievements'] ?? []) / $total * 100, 2);
                },
                "rankings" => function ($row, $mode) {
                    $total = Goals::TotalMedals();
                    if ($total == 0 || $row['Count_Medals'] === null) return null;
                    return round($row['Count_Medals'] / $total * 100, 2);
                },
            ],
            "level" => [
                "Name" => trText("Level"),
                "Icon" => "osekai-goals-level",
                "Lower_Is_Better" => false,
                "Max" => 1000,
                "api" => function ($user, $stats) {
                    return $stats['level']['current'] ?? null;
                },
                "rankings" => function ($row, $mode) {
                    return $row['Level_' . $mode] ?? null;
                },
            ],
            "ss-count" => [
                "Name" => "SS Count",
                "Icon" => "osekai-goals-ss-count",
                "Lower_Is_Better" => false,
                "Max" => 1000000,
                "api" => function ($user, $stats) {
                    if (!isset($stats['grade_counts'])) return null;

                    // gold + silver ss
                    return $stats['grade_counts']['ss'] + $stats['grade_counts']['ssh'];
                },
                "rankings" => function ($row, $mode) {
                    if ($row['Count_SS_' . $mode] === null && $row['Count_SSH_' . $mode] === null) return null;

                    return $row['Count_SS_' . $mode] + $row['Count_SSH_' . $mode];
                },
            ],
            "ranked-score" => [
                "Name" => trText("Ranked Score"),
                "Icon" => "osekai-goals-ranked-score",
                "Lower_Is_Better" => false,
                "Max" => 10000000000000,
                "api" => function ($user, $stats) {
                    return $stats['ranked_score'] ?? null;
                },
                "rankings" => function ($row, $mode) {
                    return $row['Ranked_Score_' . $mode] ?? null;
                },
            ],
            "badges" => [
                "Name" => trText("Badges"),
                "Icon" => "osekai-goals-badges",
                "Lower_Is_Better" => false,
                "Max" => 1000,
                "Per_Mode" => false,
                "api" => function ($user, $stats) {
                    return count($user['badges'] ?? []);
                },
                "rankings" => function ($row, $mode) {
                    return $row['Count_Badges'] ?? null;
                },
            ],
        ];
    }

    static function TotalMedals(): int
    {
        return (int)Connection::execSimpleSelect("SELECT COUNT(*) AS Count FROM Medals_Data", "medals_total_count", 600)[0]['Count'];
    }

    // types without the closures, for the frontend
    public static function TypesPublic(): Response
    {
        $types = [];
        foreach (Goals::Types() as $key => $type) {
            $types[] = [
                "Key" => $key,
                "Name" => $type['Name'],
                "Icon" => $type['Icon'],
                "Lower_Is_Better" => $type['Lower_Is_Better'],
                "Per_Mode" => $type['Per_Mode'] ?? true,
            ];
        }
        return new Response(true, "Success", $types);
    }

    public static function Create($data): Response
    {
        $type = $data['Type'] ?? '';
        $value = $data['Value'] ?? '';
        $gamemode = $data['Gamemode'] ?? '';

        if (!Session::LoggedIn()) return new Response(false, "Not logged in");
        if (!Permissions::Has("profiles.goals.edit", true)) return new Response(false, "You can't do that");
        $userId = Session::UserID();

        $types = Goals::Types();
        if (!isset($types[$type])) return new Response(false, "Invalid goal type");

        if (!is_numeric($value)) return new Response(false, "Invalid value");

        $number = (float)$value;
        if (is_nan($number) || is_infinite($number) || $number <= 0) return new Response(false, "Invalid value");

        $max = $types[$type]['Max'] ?? Goals::DEFAULT_MAX;
        if ($number > $max) return new Response(false, "That goal is too high");

        // stored as catch, the api side converts back to fruits
        if ($gamemode == "fruits") $gamemode = "catch";
        if (!in_array($gamemode, ["osu", "taiko", "catch", "mania"])) return new Response(false, "Invalid gamemode");

        if (isset($types[$type]['Per_Mode']) && $types[$type]['Per_Mode'] === false) {
            $gamemode = null;
        }

        $existing = Connection::execSelect("SELECT ID FROM Profiles_Goals WHERE User_ID = ? AND Type = ? AND Value = ? AND Gamemode <=> ?", "isss", [$userId, $type, $value, $gamemode]);
        if (count($existing) > 0) return new Response(false, "You already have this goal");

        Connection::execOperation("INSERT INTO Profiles_Goals (User_ID, Value, Type, Gamemode, Creation_Date) VALUES (?, ?, ?, ?, NOW())", "isss", [$userId, $value, $type, $gamemode]);

        return Goals::GetFor($userId);
    }

    public static function Delete($id): Response
    {
        if (!Session::LoggedIn()) return new Response(false, "Not logged in");
        if (!Permissions::Has("profiles.goals.edit", true)) return new Response(false, "You can't do that");
        $userId = Session::UserID();

        if (!is_numeric($id)) return new Response(false, "Invalid goal");

        Connection::execOperation("DELETE FROM Profiles_Goals WHERE ID = ? AND User_ID = ?", "ii", [$id, $userId]);

        return Goals::GetFor($userId);
    }

    public static function GetFor($user, $dataPassthrough = false): Response
    {
        $profile = $user;
        if(!$dataPassthrough) $profile = Profiles::Get($user)->content;
        $goals = Goals::Update($profile);

        return new Response(true, "Success", $goals);
    }

    public static function Update($user): array
    {
        $profile = $user;
        if (is_numeric($user)) {
            $profile = Profiles::Get($user)->content;
        }
        $osuUser = $profile['User'];

        $types = Goals::Types();
        $goals = Connection::execSelect("SELECT * FROM Profiles_Goals WHERE User_ID = ?", "i", [$osuUser['id']]);

        foreach ($goals as &$goal) {
            $current = null;

            if (isset($types[$goal['Type']]) && $types[$goal['Type']]['api'] !== null) {
                // osu api calls catch "fruits"
                $mode = $goal['Gamemode'];
                if ($mode == "catch") $mode = "fruits";

                $stats = $osuUser['statistics'] ?? null;
                if ($mode !== null) {
                    $stats = $osuUser['statistics_rulesets'][$mode] ?? null;
                }

                $current = $types[$goal['Type']]['api']($osuUser, $stats, $mode);
            }

            $goal = Goals::Check($goal, $current);
        }

        return $goals;
    }

    public static function UpdateQuick($userId): array
    {
        $row = Connection::execSelect("SELECT * FROM Rankings_Users WHERE ID = ?", "i", [$userId]);
        if (count($row) == 0) return [];
        $row = $row[0];

        $types = Goals::Types();
        $goals = Connection::execSelect("SELECT * FROM Profiles_Goals WHERE User_ID = ?", "i", [$userId]);

        foreach ($goals as &$goal) {
            $current = null;

            if (isset($types[$goal['Type']]) && $types[$goal['Type']]['rankings'] !== null) {
                // column suffix in Rankings_Users
                $mode = "Standard";
                if ($goal['Gamemode'] == "taiko") $mode = "Taiko";
                if ($goal['Gamemode'] == "catch") $mode = "Catch";
                if ($goal['Gamemode'] == "mania") $mode = "Mania";

                $current = $types[$goal['Type']]['rankings']($row, $mode);
            }

            $goal = Goals::Check($goal, $current);
        }

        return $goals;
    }

    // works out progress, and claims the goal if it's done
    static function Check($goal, $current)
    {
        $types = Goals::Types();
        $target = (float)$goal['Value'];
        $lowerIsBetter = $types[$goal['Type']]['Lower_Is_Better'] ?? false;

        $complete = false;
        $progress = null;

        if ($current !== null && $target > 0) {
            if ($lowerIsBetter) {
                // rank 0 means unranked, not first place
                $complete = $current > 0 && $current <= $target;
                $progress = 0;
                if ($current > 0) {
                    $progress = min(1, $target / $current);
                }
            } else {
                $complete = $current >= $target;
                $progress = min(1, $current / $target);
            }
        }

        if ($complete && $goal['Claimed'] === null) {
            Connection::execOperation("UPDATE Profiles_Goals SET Claimed = NOW() WHERE ID = ?", "i", [$goal['ID']]);
            $goal['Claimed'] = date("Y-m-d H:i:s");
        }

        $goal['Current_Value'] = $current;
        $goal['Progress'] = $progress;
        return $goal;
    }

    public static function ScrubUser($userId): void
    {
        Connection::execOperation("DELETE FROM Profiles_Goals WHERE User_ID = ?", "i", [$userId]);
    }
}
