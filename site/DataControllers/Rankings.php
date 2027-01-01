<?php

namespace Site\DataControllers;

use App\Osu\Api;
use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Plugins\Memcache\Memcache;

class Rankings extends DataController
{
    // every /rankings/{type} page, keep in sync with types in frontend/src/JS/Rankings/RankingTypes.js
    const PAGES = ["medals_users", "medals_rarity", "pp", "level", "accuracy", "replays", "mapsets", "subscribers", "badges", "playtime"];

    // these number (almost) every user, so they find the ones on the page before getting the rest of the columns
    const BIG = ["medals_users", "pp", "level", "accuracy", "replays", "playtime"];

    static function GenerateSQL($rankingType, $options)
    {
        $whereClause = "WHERE Rankings_Users.Is_Restricted = 0";
        $params = [];
        $paramTypes = "";

        $sql = "";

        switch ($rankingType) {
            case "medals_users":
                $sql = "
SELECT 
    Rankings_Users.*,
    Medals_Data.Count_Achieved_By AS Rarest_Medal_Frequency,
    JSON_OBJECT(
        'Medal_ID', Medals_Data.Medal_ID,
        'Name', Medals_Data.Name,
        'Link', Medals_Data.Link,
        'Frequency', Medals_Data.Frequency,
        'Count_Achieved_By', Medals_Data.Count_Achieved_By
    ) AS Medal_Data,
    ROUND((Rankings_Users.Count_Medals / TotalMedals.Total_Count) * 100, 2) AS Medal_Percentage
FROM Rankings_Users
LEFT JOIN Medals_Data 
    ON Medals_Data.Medal_ID = Rankings_Users.Rarest_Medal_ID
CROSS JOIN (
    SELECT COUNT(*) AS Total_Count FROM Medals_Data
) AS TotalMedals
$whereClause
ORDER BY Rankings_Users.Count_Medals DESC, Rarest_Medal_Frequency ASC";
                break;

            case "medals_rarity":
                $sql = "SELECT * FROM Medals_Data ORDER BY Count_Achieved_By";
                break;

            case "pp":
                if (!isset($options['type'])) return ["error" => "No 'type' specified - must be 'total' or 'stdev'"];
                $order = $options['type'] === "total" ? "PP_Total" : "PP_Stdev";
                $sql = "SELECT * FROM Rankings_Users $whereClause ORDER BY $order DESC";
                break;

            case "level":
                if (!isset($options['type'])) return ["error" => "No 'type' specified - must be 'total' or 'stdev'"];
                if ($options['type'] === "total") {
                    $sql = "SELECT *, (Level_Catch + Level_Mania + Level_Taiko + Level_Standard) AS Level_Total FROM Rankings_Users $whereClause ORDER BY Level_Total DESC";
                } else {
                    $sql = "SELECT * FROM Rankings_Users $whereClause ORDER BY Level_Stdev DESC";
                }
                break;

            case "accuracy":
                if (!isset($options['type'])) return ["error" => "No 'type' specified - must be 'total' or 'stdev'"];
                if ($options['type'] === "total") {
                    $sql = "SELECT *, (Accuracy_Standard + Accuracy_Taiko + Accuracy_Catch + Accuracy_Mania) AS Accuracy_Total FROM Rankings_Users $whereClause ORDER BY Accuracy_Total DESC";
                } else {
                    $sql = "SELECT * FROM Rankings_Users $whereClause ORDER BY Accuracy_Stdev DESC";
                }
                break;

            case "replays":
                $whereClause .= " AND Count_Replays_Watched >= 1";
                $sql = "SELECT * FROM Rankings_Users $whereClause ORDER BY Count_Replays_Watched DESC";
                break;

            case "mapsets":
                if (!isset($options['type'])) return ["error" => "No 'type' specified - must be 'ranked' or 'loved'"];
                $order = $options['type'] === "ranked" ? "Count_Maps_Ranked" : "Count_Maps_Loved";
                $whereClause .= " AND $order >= 1";
                $sql = "SELECT * FROM Rankings_Users $whereClause ORDER BY $order DESC";
                break;

            case "subscribers":
                $whereClause .= " AND Count_Subscribers >= 1";
                $sql = "SELECT * FROM Rankings_Users $whereClause ORDER BY Count_Subscribers DESC";
                break;

            case "badges":
                $whereClause .= " AND Count_Badges >= 1";
                $sql = "SELECT * FROM Rankings_Users $whereClause ORDER BY Count_Badges DESC";
                break;

            case "playtime":
                if (!isset($options['type'])) return ["error" => "No 'type' specified - must be 'total' or 'stdev'"];
                if ($options['type'] === "total") {
                    $sql = "SELECT *, (COALESCE(Play_Time_Catch/60,0) + COALESCE(Play_Time_Mania/60,0) + COALESCE(Play_Time_Taiko/60,0) + COALESCE(Play_Time_Standard/60,0)) AS Play_Time_Total FROM Rankings_Users $whereClause ORDER BY Play_Time_Total DESC";
                } else {
                    // sample stdev (n-1) across the 4 mode playtimes, mirroring the std_dev() logic used for Level/Accuracy stdev
                    $sql = "
SELECT *,
    GREATEST(
        Play_Time_Total - 2 * SQRT(
            (
                POW(COALESCE(Play_Time_Catch/60,0)    - Play_Time_Mean, 2) +
                POW(COALESCE(Play_Time_Mania/60,0)    - Play_Time_Mean, 2) +
                POW(COALESCE(Play_Time_Taiko/60,0)    - Play_Time_Mean, 2) +
                POW(COALESCE(Play_Time_Standard/60,0) - Play_Time_Mean, 2)
            ) / 3
        ),
        0
    ) AS Play_Time_Stdev
FROM (
    SELECT *,
        (
            COALESCE(Play_Time_Catch/60,0) +
            COALESCE(Play_Time_Mania/60,0) +
            COALESCE(Play_Time_Taiko/60,0) +
            COALESCE(Play_Time_Standard/60,0)
        ) AS Play_Time_Total,
        (
            COALESCE(Play_Time_Catch/60,0) +
            COALESCE(Play_Time_Mania/60,0) +
            COALESCE(Play_Time_Taiko/60,0) +
            COALESCE(Play_Time_Standard/60,0)
        ) / 4 AS Play_Time_Mean
    FROM Rankings_Users
    $whereClause
) AS PlayTimeWithMean
ORDER BY Play_Time_Stdev DESC";
                }
                break;

            default:
                return ["error" => "No ranking type specified for " . $rankingType];
        }

        return ['sql' => $sql, 'types' => $paramTypes, 'params' => $params];
    }

    static function Get($rankingType, $options = [], $limit = 50, $offset = 0)
    {
        $result = self::GenerateSQL($rankingType, $options);
        if (isset($result['error'])) return new Response(false, $result['error']);

        // parse search parameters
        $searchQuery = isset($options['query']) ? $options['query'] : null;
        $searchColumn = null;
        $searchParams = [];
        $searchTypes = "";

        if ($searchQuery !== null && isset($options['queryColumn'])) {
            $searchColumns = [
                "Username" => "Name",
                "User ID" => "ID",
                "Country" => "Country_Code"
            ];

            if ($rankingType === "medals_users") {
                $searchColumns["Rarest Medal"] = "Medal_Data";
                $searchColumns["Medal Name"] = "Medal_Data";
            }

            // it's a column of the ranking itself there
            if ($rankingType === "medals_rarity") {
                $searchColumns["Medal Name"] = "Name";
                // and there are no users in it
                unset($searchColumns["User ID"], $searchColumns["Country"]);
            }

            if (isset($searchColumns[$options['queryColumn']])) {
                $searchColumn = $searchColumns[$options['queryColumn']];
            }
        }

        // extract ORDER BY clause and clean it
        $orderByClause = "";
        if (preg_match('/ORDER BY (.+?)(?:LIMIT|$)/is', $result['sql'], $matches)) {
            $orderByPart = trim($matches[1]);
            $orderByPart = preg_replace('/\b\w+\./', '', $orderByPart);
            $orderByClause = $orderByPart;
        }

        // build search WHERE clause
        $searchWhereClause = "";
        if ($searchQuery !== null && $searchColumn !== null) {
            $useExactMatch = ($options['queryColumn'] === "User ID");

            if ($searchColumn === "Medal_Data") {
                $searchWhereClause = "WHERE JSON_UNQUOTE(JSON_EXTRACT(Medal_Data, '$.Name')) LIKE ?";
                $searchParams[] = "%$searchQuery%";
                $searchTypes .= "s";
            } else if ($useExactMatch) {
                $searchWhereClause = "WHERE $searchColumn = ?";
                $searchParams[] = $searchQuery;
                $searchTypes .= is_numeric($searchQuery) ? "i" : "s";
            } else if ($searchColumn === "Country_Code") {
                $searchWhereClause = "WHERE UPPER(Country_Code) = UPPER(?) OR Country_Code IN (SELECT Country_Code FROM Common_Countries WHERE Name LIKE ?)";
                array_push($searchParams, $searchQuery, "$searchQuery%");
                $searchTypes .= "ss";
            } else {
                $searchWhereClause = "WHERE $searchColumn LIKE ?";
                $searchParams[] = "%$searchQuery%";
                $searchTypes .= "s";
            }
        }

        $big = in_array($rankingType, self::BIG, true);
        // people with the same score need a fixed order, or they can end up on two pages or on none
        $tieColumn = "ID";
        if ($rankingType === "medals_rarity") {
            $tieColumn = "Medal_ID";
        }
        $unorderedSQL = substr($result['sql'], 0, strrpos($result['sql'], "ORDER BY"));

        // build main query with ROW_NUMBER for ranking
        if ($big) {
            $columns = "ranked.ID";
            if ($searchColumn !== null && $searchColumn !== "ID") {
                $columns .= ", ranked.$searchColumn";
            }
            $rankedSQL = "
            SELECT 
                ROW_NUMBER() OVER (ORDER BY $orderByClause, $tieColumn) AS `Rank`,
                $columns
            FROM (
                $unorderedSQL
            ) AS ranked";
        } else {
            $rankedSQL = "
            SELECT 
                ROW_NUMBER() OVER (ORDER BY $orderByClause, $tieColumn) AS `Rank`,
                ranked.*
            FROM (
                " . $result['sql'] . "
            ) AS ranked";
        }

        if ($searchWhereClause) {
            $rankedSQL = "
                SELECT * FROM (
                    $rankedSQL
                ) AS ranked_data
                $searchWhereClause AND ranked_data.`Rank` < 10000";
        } else {
            $rankedSQL = "
        SELECT * FROM (
            $rankedSQL
        ) AS ranked_data
        WHERE ranked_data.`Rank` < 10000
    ";
        }

        $rankedSQL .= "
            ORDER BY `Rank` ASC
            LIMIT ? OFFSET ?";

        if ($big) {
            $rankedSQL = "
            SELECT page.`Rank`, users.*
            FROM (
                $rankedSQL
            ) AS page
            INNER JOIN (
                $unorderedSQL
            ) AS users ON users.ID = page.ID
            ORDER BY page.`Rank` ASC";
        }

        $allParams = array_merge($result['params'], $searchParams, [$limit, $offset]);
        $allTypes = $result['types'] . $searchTypes . "ii";

        $data = Connection::execSelect($rankedSQL, $allTypes, $allParams);

        // build count query
        $countSQL = "SELECT COUNT(*) as count FROM ($unorderedSQL) AS ranked_data";

        if ($searchWhereClause) {
            $countSQL .= " " . $searchWhereClause;
        }

        $countParams = array_merge($result['params'], $searchParams);
        $countTypes = $result['types'] . $searchTypes;
        if ($rankingType === "medals_rarity" || $rankingType === "mapsets" || $rankingType === "replays" || $rankingType === "subscribers" || $rankingType === "badges") {
            $totalCount = Connection::execSelect($countSQL, $countTypes, $countParams)[0]['count'] ?? 0;
        } else {
            $totalCount = 10000;
        }
        if($totalCount > 10000) $totalCount = 10000;

        // parse JSON fields
        foreach ($data as &$row) {
            if (isset($row['Medal_Data'])) {
                $row['Medal_Data'] = json_decode($row['Medal_Data'], true);
            }
        }

        if ($rankingType === "medals_rarity") {
            $medalIds = Users::Current()["medals"] ?? [];
            foreach ($data as &$row) {
                $row['Achieved'] = in_array($row['Medal_ID'], $medalIds);
            }
        }

        return new Response(true, "ok", ["data" => $data, "max" => $totalCount, "sql" => $rankedSQL, "params" => $allParams, "types" => $allTypes]);
    }

    static function Top($rankingType, $type = "")
    {
        return Memcache::Layer("rankings_card_" . $rankingType . "_" . $type, function () use ($rankingType, $type) {
            return self::Get($rankingType, ["type" => $type], 10)->content["data"];
        }, 600);
    }

    // $id can be a username too
    static function AddUser($id)
    {
        $user = Api::FindUser($id);
        if ($user === null) {
            return new Response(false, trText("User not found"));
        }

        $exists = Connection::execSelect("SELECT ID FROM Rankings_Users WHERE ID = ?", "i", [$user["id"]]);
        if (count($exists) > 0) {
            return new Response(false, trText("User already exists"));
        }

        Connection::execOperation("INSERT INTO Rankings_Users (ID) VALUES (?)", "i", [$user["id"]]);
        return new Response(true, "ok");
    }
}
