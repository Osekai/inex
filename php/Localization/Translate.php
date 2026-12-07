<?php

namespace Localization;

use API\Response;
use Database\Connection;

// the /translate page, weblate and inex side by side in iframes
class Translate
{
    // most pages to try for one message
    private static int $maxPaths = 15;
    // seen pages kept per message, newest first
    private static int $maxSeen = 3;

    // everything the page needs per message: weblate checksum, pages it could be on (best first) and where it comes from
    // paths are shared between messages, so units point at them by index
    public static function PageData(): array
    {
        $code = \Caching::Layer("translate_code_paths_" . trim(\ApplicationVersion::revision()), function () {
            return self::CodePaths();
        }, 600);
        $seen = self::SeenPaths();

        $paths = [];
        $pathIndexes = [];
        $units = [];

        foreach (Connection::execSimpleSelect("SELECT `Message_ID`, `Checksum` FROM `Translations_Units`") as $row) {
            $id = $row['Message_ID'];

            $candidates = [];
            foreach ($seen[$id] ?? [] as $path) {
                $candidates[] = $path;
            }
            foreach ($code['paths'][$id] ?? [] as $path) {
                $candidates[] = $path;
            }
            $candidates = array_slice(array_values(array_unique($candidates)), 0, self::$maxPaths);

            $indexes = [];
            foreach ($candidates as $path) {
                if (!isset($pathIndexes[$path])) {
                    $pathIndexes[$path] = count($paths);
                    $paths[] = $path;
                }
                $indexes[] = $pathIndexes[$path];
            }

            $units[$id] = [
                "c" => $row['Checksum'],
                "p" => $indexes,
                "l" => $code['locations'][$id] ?? null,
            ];
        }

        return [
            "paths" => $paths,
            "units" => (object)$units,
        ];
    }

    // pages translators have actually seen each message on
    private static function SeenPaths(): array
    {
        $seen = [];
        foreach (Connection::execSimpleSelect("SELECT `Message_ID`, `Path` FROM `Translations_Seen` ORDER BY `Last_Seen` DESC") as $row) {
            $id = $row['Message_ID'];
            if (!isset($seen[$id])) $seen[$id] = [];
            if (count($seen[$id]) >= self::$maxSeen) continue;
            $seen[$id][] = $row['Path'];
        }
        return $seen;
    }

    // pages worked out from the code: pot references -> page bundles (translate-sources.json from webpack) or php views -> routes
    public static function CodePaths(): array
    {
        $references = self::PotReferences();
        $routes = self::RoutePatterns();

        $sources = [];
        $sourcesPath = ROOT . "/frontend/dist/translate-sources.json";
        if (file_exists($sourcesPath)) {
            $sources = json_decode(file_get_contents($sourcesPath), true) ?? [];
        }

        $paths = [];
        $locations = [];

        foreach ($references as $id => $files) {
            $locations[$id] = $files[0] ?? null;

            $patterns = [];
            $everywhere = false;
            $hints = [];

            foreach ($files as $reference) {
                $file = preg_replace('/:\d+$/', '', $reference);
                $line = (int)substr($reference, strlen($file) + 1);

                if (str_starts_with($file, "frontend/")) {
                    foreach (self::EnclosingKeys($file, $line) as $key) {
                        $hints[$key] = true;
                    }
                    foreach ($sources[$file] ?? [] as $bundle) {
                        // index is on every page
                        if ($bundle === "index") {
                            $everywhere = true;
                            continue;
                        }
                        foreach ($routes['bundles'][$bundle] ?? [] as $pattern) {
                            $patterns[] = $pattern;
                        }
                    }
                    continue;
                }

                if (str_starts_with($file, "templates/") || str_starts_with($file, "views/elements/")) {
                    $everywhere = true;
                    continue;
                }

                if (preg_match('#^views/([a-z0-9_]+)\.php$#', $file, $match)) {
                    foreach ($routes['views'][$match[1]] ?? [] as $pattern) {
                        $patterns[] = $pattern;
                    }
                    continue;
                }

                // php/Data/Profiles/Goals.php and php/Data/Rankings.php are mostly used by the view with the same name
                if (preg_match('#^php/Data/([A-Za-z0-9_]+)#', $file, $match)) {
                    $view = strtolower(preg_replace('/\.php$/', '', $match[1]));
                    foreach ($routes['views'][$view] ?? [] as $pattern) {
                        $patterns[] = $pattern;
                    }
                }
            }

            // hinted values first, like the "badges" in /rankings/badges for a string inside types.badges
            $hinted = [];
            $rest = [];
            foreach (array_unique($patterns) as $pattern) {
                foreach (self::PatternPaths($pattern) as $value => $path) {
                    if (isset($hints[$value])) {
                        $hinted[] = $path;
                    } else {
                        $rest[] = $path;
                    }
                }
            }
            $list = array_merge($hinted, $rest);
            // the page you're already on gets checked first anyway, home is a decent second guess
            if ($everywhere) {
                $list[] = "/";
            }

            $paths[$id] = array_values(array_unique($list));
        }

        return ["paths" => $paths, "locations" => $locations];
    }

    // lingui id => file:line references, from the pot weblate uses
    private static function PotReferences(): array
    {
        $path = Translations::$poDir . "/messages.pot";
        if (!file_exists($path)) return [];

        $references = [];
        $entry = ["files" => [], "msgctxt" => null, "msgid" => null];
        $field = null;

        $lines = file($path, FILE_IGNORE_NEW_LINES);
        // flush the last entry too
        $lines[] = "";

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === "") {
                if ($entry["msgid"] !== null && $entry["msgid"] !== "") {
                    $references[Translations::Id($entry["msgid"], $entry["msgctxt"])] = $entry["files"];
                }
                $entry = ["files" => [], "msgctxt" => null, "msgid" => null];
                $field = null;
                continue;
            }

            if (str_starts_with($line, "#:")) {
                foreach (preg_split('/\s+/', trim(substr($line, 2))) as $file) {
                    if ($file !== "") $entry["files"][] = $file;
                }
                continue;
            }

            if (str_starts_with($line, "#")) continue;

            if (preg_match('/^(msgctxt|msgid|msgstr)\s+"(.*)"$/', $line, $match)) {
                $field = $match[1];
                if ($field !== "msgstr") {
                    $entry[$field] = stripcslashes($match[2]);
                }
                continue;
            }

            if ($field !== null && $field !== "msgstr" && preg_match('/^"(.*)"$/', $line, $match)) {
                $entry[$field] .= stripcslashes($match[1]);
            }
        }

        return $references;
    }

    // route patterns per php view and per page bundle, read out of routes_frontend.php
    private static function RoutePatterns(): array
    {
        $routes = ["views" => [], "bundles" => []];
        $code = file_get_contents(ROOT . "/routes_frontend.php");

        $add = function ($view, $bundle, $pattern) use (&$routes) {
            if ($pattern === "/translate") return;
            $routes["views"][$view][] = $pattern;
            $routes["bundles"][$bundle][] = $pattern;
        };

        // $router->get('/x', function () { ... DrawViewWithTemplate("x", ...) ... });
        preg_match_all('/\$router->get\(\s*\'([^\']+)\'\s*,\s*function\s*\([^)]*\)\s*\{(.*?)\n\}\);/s', $code, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            // permission gated pages are admin stuff, not translated and blank for everyone else
            if (str_contains($match[2], "HasPermission")) continue;
            if (!preg_match('/DrawViewWithTemplate\(\s*(\[[^\]]*\]|"[^"]*"|\'[^\']*\')/', $match[2], $view)) continue;

            preg_match_all('/["\']([^"\']+)["\']/', $view[1], $names);
            // ["real view", "name the page thinks it is"]
            $viewName = $names[1][0];
            $bundleName = $names[1][1] ?? $viewName;
            $add($viewName, $bundleName, $match[1]);
        }

        // the router's 404 handler, any path that doesn't exist shows it
        $add("404", "404", "/404");

        // $router->get('/x', Page("x"));
        preg_match_all('/\$router->get\(\s*\'([^\']+)\'\s*,\s*(?:Login)?Page\(\s*["\']([^"\']+)["\']/', $code, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $add($match[2], $match[2], $match[1]);
        }

        return $routes;
    }

    // real paths for a route pattern keyed by the value used, patterns with a parameter get stand-in values
    private static function PatternPaths(string $pattern): array
    {
        if (!str_contains($pattern, "(")) {
            return ["" => self::NormalisePath($pattern)];
        }

        $paths = [];
        foreach (self::Examples($pattern) as $value) {
            $paths[$value] = self::NormalisePath(preg_replace('/\([^)]*\)/', $value, $pattern, 1));
        }
        return $paths;
    }

    // object keys the line sits inside, so a string in `"badges": { ... }` can hint at /rankings/badges
    private static function EnclosingKeys(string $file, int $line): array
    {
        static $files = [];

        if (!isset($files[$file])) {
            $files[$file] = [];
            $path = ROOT . "/" . $file;
            if (file_exists($path)) {
                $files[$file] = file($path, FILE_IGNORE_NEW_LINES);
            }
        }

        // a stack of open braces, each with the key it was opened for (or null)
        $stack = [];
        $lines = $files[$file];
        for ($i = 0; $i < count($lines) && $i < $line; $i++) {
            $key = null;
            if (preg_match('/^\s*["\']?([A-Za-z0-9_]+)["\']?\s*:\s*\{/', $lines[$i], $match)) {
                $key = $match[1];
            }

            $chars = str_split($lines[$i]);
            foreach ($chars as $char) {
                if ($char === "{") {
                    $stack[] = $key;
                    // only the first brace on the line belongs to the key
                    $key = null;
                }
                if ($char === "}") {
                    array_pop($stack);
                }
            }
        }

        $keys = [];
        foreach ($stack as $key) {
            if ($key !== null) $keys[] = $key;
        }
        return $keys;
    }

    private static function NormalisePath(string $path): string
    {
        if ($path === "/") return $path;
        return rtrim($path, "/");
    }

    // stand-in values for route parameters, pages translators have actually been on are tried before these
    private static function Examples(string $pattern): array
    {
        if ($pattern === '/medals/([^/]+)/') {
            $rows = Connection::execSimpleSelect("SELECT `Name` FROM `Medals_Data` ORDER BY `Medal_ID` LIMIT 1");
            if (count($rows) > 0) return [rawurlencode($rows[0]['Name'])];
        }
        if ($pattern === '/badges/([^/]+)/') {
            return ["kies_extreme_stats_tournament_winner"];
        }
        if ($pattern === '/profiles/([^/]+)/') {
            // someone else's profile, then your own for the owner-only bits
            return ["7562902", "me"];
        }
        if ($pattern === '/rankings/([^/]+)/') {
            return \Data\Rankings::PAGES;
        }
        return [];
    }

    // the overlay reports which messages rendered on a page, so /translate knows where to send you for one
    public static function RecordSeen($path, $ids): Response
    {
        if (!Translations::TranslateMode()) {
            return new Response(false, "Not in translate mode");
        }
        if (!is_string($path) || !str_starts_with($path, "/") || strlen($path) > 255) {
            return new Response(false, "Bad path");
        }
        if (!is_array($ids)) {
            return new Response(false, "Bad ids");
        }

        $valid = [];
        foreach ($ids as $id) {
            if (!is_string($id)) continue;
            if (!preg_match('/^[A-Za-z0-9_-]{6}$/', $id)) continue;
            $valid[$id] = true;
        }
        $valid = array_slice(array_keys($valid), 0, 2000);

        if (count($valid) === 0) {
            return new Response(true, "");
        }

        // only ids weblate knows about
        $placeholders = implode(", ", array_fill(0, count($valid), "?"));
        Connection::execOperation(
            "INSERT INTO `Translations_Seen` (`Message_ID`, `Path`)
            SELECT `Message_ID`, ? FROM `Translations_Units` WHERE `Message_ID` IN ($placeholders)
            ON DUPLICATE KEY UPDATE `Last_Seen` = CURRENT_TIMESTAMP",
            "s" . str_repeat("s", count($valid)), array_merge([$path], $valid));

        return new Response(true, "");
    }
}
