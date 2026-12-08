<?php

namespace Data\Home;

use API\Response;
use Data\OsekaiUsers;
use Database\Connection;
use Database\Session;

// donators on the homepage, everything gets totalled up in GBP
class Donations
{
    // rough rates into GBP
    public static array $rates = [
        "GBP" => 1,
        "EUR" => 0.86,
        "USD" => 0.75,
    ];

    // supporter role => GBP total needed, highest first
    public static array $tiers = [
        3 => 100,
        2 => 50,
        1 => 0,
    ];

    public static function ToGBP($amount, $currency): float
    {
        return (float)$amount * self::$rates[$currency];
    }

    public static function GetTier($total): int
    {
        foreach (self::$tiers as $role => $minimum) {
            if ($total >= $minimum) {
                return $role;
            }
        }
        return 1;
    }

    // every donator with their donations, combined here instead of stored
    public static function Grouped($userId = null): array
    {
        $sql = "SELECT d.*, (SELECT Name FROM Merged_Users WHERE Merged_Users.User_ID = d.User_ID LIMIT 1) AS Name
            FROM Home_Donations d";
        $types = "";
        $params = [];
        if ($userId !== null) {
            $sql .= " WHERE d.User_ID = ?";
            $types = "i";
            $params = [$userId];
        }
        $sql .= " ORDER BY d.Donated_At DESC, d.ID DESC";

        $rows = Connection::execSelect($sql, $types, $params);

        $users = [];
        foreach ($rows as $row) {
            $id = $row['User_ID'];
            if (!isset($users[$id])) {
                $users[$id] = [
                    "User_ID" => $id,
                    "Name" => $row['Name'],
                    "Name_Found" => $row['Name'] !== null,
                    "Total" => 0,
                    "Tier" => 1,
                    "Donations" => [],
                ];
            }

            // merged users wins, otherwise the first fallback we've got
            if ($users[$id]['Name'] === null) {
                $users[$id]['Name'] = $row['Name_Fallback'];
            }

            unset($row['Name']);
            $users[$id]['Total'] += self::ToGBP($row['Amount'], $row['Currency']);
            $users[$id]['Donations'][] = $row;
        }

        foreach ($users as &$user) {
            if ($user['Name'] === null) {
                $user['Name'] = "#" . $user['User_ID'];
            }
            $user['Total'] = round($user['Total'], 2);
            $user['Tier'] = self::GetTier($user['Total']);
        }
        unset($user);

        usort($users, function ($a, $b) {
            return $b['Total'] <=> $a['Total'];
        });

        return $users;
    }

    // swaps the user's supporter role to whatever their total says now
    public static function SyncRoles($userId): void
    {
        Connection::execOperation("DELETE FROM System_Roles_Assignments WHERE User_ID = ? AND Role_ID IN (1, 2, 3)", "i", [$userId]);

        $grouped = self::Grouped($userId);
        if (count($grouped) == 0) return;

        Connection::execOperation("INSERT INTO System_Roles_Assignments (User_ID, Role_ID) VALUES (?, ?)", "ii", [$userId, $grouped[0]['Tier']]);
    }

    public static function GetAll(): Response
    {
        if (!Session::LoggedIn()) return new Response(false, "Not logged in");
        if (!OsekaiUsers::HasPermission("donations.admin")) return new Response(false, "You can't do that");

        return new Response(true, "Success", self::Grouped());
    }

    public static function Lookup($userId): Response
    {
        if (!Session::LoggedIn()) return new Response(false, "Not logged in");
        if (!OsekaiUsers::HasPermission("donations.admin")) return new Response(false, "You can't do that");
        if (!is_numeric($userId)) return new Response(false, "Invalid user ID");

        $user = Connection::execSelect("SELECT Name FROM Merged_Users WHERE User_ID = ? LIMIT 1", "i", [$userId]);
        if (count($user) == 0) return new Response(false, "User not found");

        return new Response(true, "Success", $user[0]);
    }

    public static function Create($userId, $amount, $currency, $date, $nameFallback, $note): Response
    {
        if (!Session::LoggedIn()) return new Response(false, "Not logged in");
        if (!OsekaiUsers::HasPermission("donations.admin")) return new Response(false, "You can't do that");
        if (!is_numeric($userId)) return new Response(false, "Invalid user ID");
        if (!is_numeric($amount) || $amount <= 0) return new Response(false, "Invalid amount");
        if (!isset(self::$rates[$currency])) return new Response(false, "Unknown currency");

        $parsed = \DateTime::createFromFormat("Y-m-d", $date);
        if ($parsed === false || $parsed->format("Y-m-d") !== $date) return new Response(false, "Invalid date");

        $nameFallback = trim($nameFallback);
        if ($nameFallback == "") {
            $nameFallback = null;
        }
        $note = trim($note);
        if ($note == "") {
            $note = null;
        }

        Connection::execOperation(
            "INSERT INTO Home_Donations (User_ID, Amount, Currency, Name_Fallback, Note, Donated_At, Added_By) VALUES (?, ?, ?, ?, ?, ?, ?)",
            "idssssi",
            [$userId, $amount, $currency, $nameFallback, $note, $date, Session::UserData()['id']]
        );

        self::SyncRoles($userId);

        return self::GetAll();
    }

    public static function Delete($id): Response
    {
        if (!Session::LoggedIn()) return new Response(false, "Not logged in");
        if (!OsekaiUsers::HasPermission("donations.admin")) return new Response(false, "You can't do that");
        if (!is_numeric($id)) return new Response(false, "Invalid donation");

        $donation = Connection::execSelect("SELECT User_ID FROM Home_Donations WHERE ID = ?", "i", [$id]);
        if (count($donation) == 0) return new Response(false, "Donation not found");

        Connection::execOperation("DELETE FROM Home_Donations WHERE ID = ?", "i", [$id]);

        self::SyncRoles($donation[0]['User_ID']);

        return self::GetAll();
    }
}
