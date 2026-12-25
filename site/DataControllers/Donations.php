<?php

namespace Site\DataControllers;

use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;
use Tirian\Plugins\Roles\Roles;
use Tirian\Plugins\Session\Session;

// donators on the homepage, everything gets totalled up in GBP
class Donations extends DataController
{
    // rough rates into GBP
    public static array $rates = [
        "GBP" => 1,
        "EUR" => 0.86,
        "USD" => 0.75,
    ];

    // supporter tier => GBP total needed, highest first
    public static array $tiers = [
        3 => 100,
        2 => 50,
        1 => 0,
    ];

    // Single.ImportOld makes these roles from the old ones
    public static array $roles = [
        1 => "SupporterTier1",
        2 => "SupporterTier2",
        3 => "SupporterTier3",
    ];

    public static function ToGBP($amount, $currency): float
    {
        return (float)$amount * self::$rates[$currency];
    }

    public static function GetTier($total): int
    {
        foreach (self::$tiers as $tier => $minimum) {
            if ($total >= $minimum) {
                return $tier;
            }
        }
        return 1;
    }

    // every donator with their donations, combined here instead of stored
    public static function Grouped($userId = null): array
    {
        // not Merged_Users, mysql builds all of that view every time
        $sql = "SELECT d.*, COALESCE(NULLIF(Rankings_Users.Name, ''), System_Users.Name) AS Name
            FROM Home_Donations d
            LEFT JOIN Rankings_Users ON Rankings_Users.ID = d.User_ID
            LEFT JOIN System_Users ON System_Users.User_ID = d.User_ID";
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

            // the osu! name wins, otherwise the first fallback we've got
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
        foreach (self::$roles as $key) {
            Roles::Take($userId, $key);
        }

        $grouped = self::Grouped($userId);
        if (count($grouped) == 0) {
            return;
        }

        Roles::Give($userId, self::$roles[$grouped[0]['Tier']]);
    }

    public static function GetAll(): Response
    {
        return new Response(true, "Success", self::Grouped());
    }

    public static function Lookup($userId): Response
    {
        if (!is_numeric($userId)) return new Response(false, "Invalid user ID");

        $user = Connection::execSelect("SELECT Name FROM Merged_Users WHERE User_ID = ? LIMIT 1", "i", [$userId]);
        if (count($user) == 0) return new Response(false, "User not found");

        return new Response(true, "Success", $user[0]);
    }

    public static function Create($data): Response
    {
        $userId = $data['User_ID'] ?? '';
        $amount = $data['Amount'] ?? '';
        $currency = $data['Currency'] ?? '';
        $date = $data['Donated_At'] ?? '';
        $nameFallback = $data['Name_Fallback'] ?? '';
        $note = $data['Note'] ?? '';

        // roles only take whole ids
        if (!ctype_digit((string)$userId)) return new Response(false, "Invalid user ID");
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
            [$userId, $amount, $currency, $nameFallback, $note, $date, Session::UserID()]
        );

        self::SyncRoles($userId);

        return self::GetAll();
    }

    public static function Delete($id): Response
    {
        if (!is_numeric($id)) return new Response(false, "Invalid donation");

        $donation = Connection::execSelect("SELECT User_ID FROM Home_Donations WHERE ID = ?", "i", [$id]);
        if (count($donation) == 0) return new Response(false, "Donation not found");

        Connection::execOperation("DELETE FROM Home_Donations WHERE ID = ?", "i", [$id]);

        self::SyncRoles($donation[0]['User_ID']);

        return self::GetAll();
    }
}
