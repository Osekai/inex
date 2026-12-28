<?php

namespace Site\DataControllers;

use App\Osu\Api;
use Site\DataControllers\Profiles\Bio;
use Site\DataControllers\Profiles\Goals;
use Site\DataControllers\Profiles\Timeline;
use Site\DataControllers\Profiles\FavouriteMedal;
use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Debug\Timings;
use Tirian\Plugins\Memcache\Memcache;

class Profiles extends DataController
{
    // banners can be a lot older, and don't have statistics_rulesets
    static function Get($id, $gamemode = "", $banner = false) {
        if(is_object($id)) return new Response(true, "Probably already a user", $id);

        // osu api calls catch "fruits"
        if ($gamemode == "catch") $gamemode = "fruits";

        $x = new Timings("profiles_fetch");
        if ($banner) {
            $user = Memcache::Layer("profiles_banner_fetch_" . $id . "_" . $gamemode, function() use ($id, $gamemode) {
                return Api::FindUser($id, $gamemode);
            }, 1800);
        } else {
            // short, people refresh to see their new medals
            $user = Memcache::Layer("profiles_user_fetch_" . $id . "_" . $gamemode, function() use ($id, $gamemode) {
                // the single user endpoint doesn't have per mode stats, goals need them
                if (ctype_digit((string)$id)) return Api::UserWithRulesets($id, $gamemode);

                $user = Api::FindUser($id, $gamemode);
                if (!is_array($user)) return $user;
                $user['statistics_rulesets'] = Api::GetUserRulesets($user['id']);
                return $user;
            }, 10);
        }
        $x->Finish();

        // the osu api gives back a non array when the user is missing
        if(!is_array($user)) return new Response(false, "User not found");

        // which mode the statistics are for, goals need it for country rank
        $user['Statistics_Mode'] = $gamemode;
        if ($gamemode == "") $user['Statistics_Mode'] = $user['playmode'];

        $x = new Timings("profiles_medals");
        $medals = Medals::GetAll()->content;
        $x->Finish();


        // no medals released yet shouldn't divide by zero
        $percent = function ($achieved, $released) {
            if ($released == 0) return 0;
            return round(($achieved / $released) * 100, 2);
        };

        $graph_medalPercentageOverTimeRelative = [];
        $graph_medalPercentageOverTimeTotal = [];

        $releaseDates = array_column($medals, 'Date_Released');
        sort($releaseDates);

        $achievedDates = array_column($user['user_achievements'], 'achieved_at');
        sort($achievedDates);

        $totalReleased = 0;
        $totalAchieved = 0;
        $r = 0;
        $a = 0;

        while ($r < count($releaseDates) || $a < count($achievedDates)) {
            $release = $releaseDates[$r] ?? PHP_INT_MAX;
            $achieved = $achievedDates[$a] ?? PHP_INT_MAX;

            if ($release <= $achieved) {
                $totalReleased++;
                $r++;
            } else {
                $totalAchieved++;
                $a++;
            }
            if ($totalAchieved < 1) continue;
            $graph_medalPercentageOverTimeRelative[] = [
                'Date' => min($release, $achieved),
                'Percentage' => $percent($totalAchieved, $totalReleased),
                'Achieved' => $totalAchieved,
                'Released' => $totalReleased,
            ];
        }

        $graph_medalPercentageOverTimeRelative[] = [
            'Date' => date('Y-m-d\TH:i:s\Z'),
            'Percentage' => $percent($totalAchieved, $totalReleased),
            'Achieved' => $totalAchieved,
            'Released' => $totalReleased,
        ];

        $deduped = [];
        foreach ($graph_medalPercentageOverTimeRelative as $point) {
            $day = substr($point['Date'], 0, 10);
            $deduped[$day] = $point;
        }
        $graph_medalPercentageOverTimeRelative = array_values($deduped);

        $totalMedals = count($releaseDates);
        $totalAchieved = 0;
        foreach ($achievedDates as $date) {
            $totalAchieved++;
            $graph_medalPercentageOverTimeTotal[] = [
                'Date' => $date,
                'Percentage' => $percent($totalAchieved, $totalMedals),
                'Achieved' => $totalAchieved,
                'Released' => $totalMedals,
            ];
        }

        $graph_medalPercentageOverTimeTotal[] = [
            'Date' => date('Y-m-d\TH:i:s\Z'),
            'Percentage' => $percent($totalAchieved, $totalMedals),
            'Achieved' => $totalAchieved,
            'Released' => $totalMedals,
        ];


        $osekaiUser = Connection::execSelect("
        SELECT
    u.*,
    u.Join_Date AS Rankings_Join_Date,
    r.Rank_Medals_Global,
    r.Rank_Medals_Country,
    r.Rank_PP_Total_Global,
    r.Rank_PP_Total_Country,
    r.Rank_PP_Stdev_Global,
    r.Rank_PP_Stdev_Country,
    COALESCE(s.Stats_Comment_Count, 0) AS Stats_Comment_Count,
    COALESCE(s.Stats_Vote_Count, 0)    AS Stats_Vote_Count,
    COALESCE(s.Stats_Beatmap_Count, 0) AS Stats_Beatmap_Count,
    Joined_At,
    Roles
FROM (SELECT ? AS User_ID) base
LEFT JOIN Rankings_Users u ON u.ID = base.User_ID
LEFT JOIN (
    -- a rank is how many people are above you, so count those instead of numbering everyone. same score goes by id
    SELECT
        ID,
        CAST(SUM(Above_Medals) + 1 AS SIGNED) AS Rank_Medals_Global,
        CAST(SUM(Above_Medals AND Same_Country) + 1 AS SIGNED) AS Rank_Medals_Country,
        CAST(SUM(Above_PP_Total) + 1 AS SIGNED) AS Rank_PP_Total_Global,
        CAST(SUM(Above_PP_Total AND Same_Country) + 1 AS SIGNED) AS Rank_PP_Total_Country,
        CAST(SUM(Above_PP_Stdev) + 1 AS SIGNED) AS Rank_PP_Stdev_Global,
        CAST(SUM(Above_PP_Stdev AND Same_Country) + 1 AS SIGNED) AS Rank_PP_Stdev_Country
    FROM (
        SELECT
            me.ID,
            ru.Country_Code <=> me.Country_Code AS Same_Country,
            (-COALESCE(ru.Count_Medals, -1), COALESCE(md.Count_Achieved_By, -1), ru.ID)
                < (-COALESCE(me.Count_Medals, -1), COALESCE(me_md.Count_Achieved_By, -1), me.ID) AS Above_Medals,
            (-COALESCE(ru.PP_Total, -1), ru.ID) < (-COALESCE(me.PP_Total, -1), me.ID) AS Above_PP_Total,
            (-COALESCE(ru.PP_Stdev, -1), ru.ID) < (-COALESCE(me.PP_Stdev, -1), me.ID) AS Above_PP_Stdev
        FROM Rankings_Users me
        LEFT JOIN Medals_Data me_md ON me_md.Medal_ID = me.Rarest_Medal_ID
        INNER JOIN Rankings_Users ru ON ru.Is_Restricted = 0
        LEFT JOIN Medals_Data md ON md.Medal_ID = ru.Rarest_Medal_ID
        WHERE me.ID = ? AND me.Is_Restricted = 0
    ) AS compared
    GROUP BY ID
) AS r ON r.ID = base.User_ID
LEFT JOIN (
    SELECT
        User_ID,
        (SELECT COUNT(*) FROM Common_Comments WHERE Common_Comments.User_ID = x.User_ID)  AS Stats_Comment_Count,
        (SELECT COUNT(*) FROM Common_Votes    WHERE Common_Votes.User_ID    = x.User_ID)  AS Stats_Vote_Count,
        (SELECT COUNT(*) FROM Medals_Beatmaps WHERE Medals_Beatmaps.Beatmap_Submitted_User_ID = x.User_ID) AS Stats_Beatmap_Count,
        (SELECT System_Users.Joined_Date FROM System_Users WHERE System_Users.User_ID = x.User_ID) AS Joined_At,
        (SELECT GROUP_CONCAT(DISTINCT Tirian_Role_Assignments.Role_ID SEPARATOR ',') FROM Tirian_Role_Assignments WHERE Tirian_Role_Assignments.User_ID = x.User_ID) AS Roles
    FROM (SELECT ? AS User_ID) x
) AS s ON s.User_ID = base.User_ID;
", "iii", [$user['id'], $user['id'], $user['id']])[0];

        foreach($medals as &$medal) {
            $medal['Obtained'] = false;
            $medal['Obtained_Date'] = null;
            foreach($user['user_achievements'] as $achievement) {
                if($achievement['achievement_id'] == $medal['Medal_ID']) {
                    $medal['Obtained'] = true;
                    $medal['Obtained_Date'] = $achievement['achieved_at'];
                }
            }
        }

        $data = [
            "User" => $user,
            // false until scripts26 has filled in their Rankings_Users row, the frontend hides anything that needs it
            "InRankingState" => $osekaiUser['Rankings_Join_Date'] !== null,
            "Medals" => $medals,
            "Osekai" => [
                "Statistics" => [
                    "Global" => [
                        "Comments" => $osekaiUser['Stats_Comment_Count'],
                    ],
                    "Medals" => [
                        "Beatmaps" => $osekaiUser['Stats_Beatmap_Count'],
                        "Votes" => $osekaiUser['Stats_Vote_Count'],
                    ]
                ],
                "Joined" => $osekaiUser['Joined_At'],
                "Roles" => $osekaiUser['Roles'],
            ],
            "Graphs" => [
                "MedalPercentageOverTime" => [
                    "Relative" => $graph_medalPercentageOverTimeRelative,
                    "Total" => $graph_medalPercentageOverTimeTotal,
                ]
            ],
            "Statistics" => [
                "Medals" => [
                    "TotalReleased" => $totalReleased,
                    "TotalAchieved" => $totalAchieved,
                    "Percentage" => $percent($totalAchieved, $totalMedals),
                    "Ranks" => [
                        "Global" => $osekaiUser['Rank_Medals_Global'],
                        "Country" => $osekaiUser['Rank_Medals_Country'],
                    ],
                ],
                "AllMode" => [
                    "Stdev" => [
                        "Global" => $osekaiUser['Rank_PP_Stdev_Global'],
                        "Country" => $osekaiUser['Rank_PP_Stdev_Country'],
                        "PP" => $osekaiUser['PP_Stdev'],

                        "Accuracy" => $osekaiUser['Accuracy_Stdev'],
                    ],
                    "Total" => [
                        "Global" => $osekaiUser['Rank_PP_Total_Global'],
                        "Country" => $osekaiUser['Rank_PP_Total_Country'],
                        "PP" => $osekaiUser['PP_Total'],
                        "Accuracy" => $osekaiUser['Accuracy_Catch'] + $osekaiUser['Accuracy_Mania'] +
                            $osekaiUser['Accuracy_Taiko'] + $osekaiUser['Accuracy_Standard']
                    ],

                ]
            ]
        ];
        $data['Goals'] = Goals::GetFor($data, true);
        $data['Timeline'] = Timeline::GetFor($data['User']['id']);
        $data['Favourite_Medal'] = FavouriteMedal::Get($data['User']['id'])->content;
        $data['Bio'] = Bio::Get($data['User']['id'])->content;
        $data['Bio_Html'] = Bio::Render($data['Bio']);
        // tirian's responses have an alert property, the old ones didn't
        unset($data['Goals']->alert, $data['Timeline']->alert);
        return new Response(true, "ok", $data);
    }

    public static function GetSmall($id)
    {
        $user = Connection::execSelect("SELECT Merged_Users.*, Rankings_Users.*, Merged_Users.Name, (SELECT COUNT(*) FROM Medals_Data) AS Medals_Total
         FROM Merged_Users
         LEFT JOIN Rankings_Users ON Merged_Users.User_ID = Rankings_Users.ID
         WHERE Merged_Users.User_ID = ?", "i", [(int)$id]);
        if (count($user) == 0) return new Response(false, "User not found");
        return new Response(true, "ok", $user[0]);
    }

    // the bio and favourite medal are one row, so neither Bio nor FavouriteMedal owns it
    static function ScrubUser($userId)
    {
        Connection::execOperation("DELETE FROM Profiles_Data WHERE User_ID = ?", "i", [$userId]);
    }
}
