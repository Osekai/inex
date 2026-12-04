<?php
// ported from anthera: php/Localization/Translations.php

namespace Localization;

use Database\Connection;
use MessageFormatter;

class Translations
{
    public static string $sourceLocale = "en"; 
    public static string $cookieName = "lang";
    // set by the /translate page, holds the locale being translated
    public static string $translateCookieName = "translate";
    // set by /translate_enable, shows the language picker before localization is released
    public static string $pickerCookieName = "translate_enable";

    // po files from weblate (the lang repo)
    public static string $poDir = ROOT . "/public/lang";
    // compiled {id: message} json per locale, built by the UpdateTranslations task
    public static string $compiledDir = ROOT . "/temp/lang";
    // branch weblate commits to in the lang repo
    public static string $repoBranch = "main";

    private static ?string $locale = null;
    private static ?array $messages = null;
    private static ?bool $translateMode = null;

    // the languages we support, from the hardcoded list
    public static function Locales(): array
    {
        return Languages::Codes();
    }

    public static function Locale(): string
    {
        if (self::$locale === null) {
            self::$locale = self::PickLocale();
        }
        return self::$locale;
    }

    public static function SetLocale(string $locale): void
    {
        if (!in_array($locale, self::Locales(), true)) return;

        self::$locale = $locale;
        self::$messages = null;
        setcookie(self::$cookieName, $locale, time() + 31536000, "/");
    }

    public static function PickerEnabled(): bool
    {
        return isset($_COOKIE[self::$pickerCookieName]);
    }

    // translate mode is the inex side of /translate: every message gets wrapped in markers with its id for the overlay.
    // the cookie is shared with normal tabs, so it only counts for pages loaded in an iframe and requests made from them
    public static function TranslateMode(): bool
    {
        if (self::$translateMode !== null) return self::$translateMode;

        self::$translateMode = false;

        $locale = $_COOKIE[self::$translateCookieName] ?? null;
        if ($locale === null) return false;
        if ($locale === self::$sourceLocale) return false;
        if ($locale === Languages::$debugCode) return false;
        if (!in_array($locale, self::Locales(), true)) return false;

        $inFrame = ($_SERVER["HTTP_SEC_FETCH_DEST"] ?? "") === "iframe";
        // requests.js sends this from inside translate mode
        $fromFrame = ($_SERVER["HTTP_X_TRANSLATE_MODE"] ?? "") === "1";

        if ($inFrame || $fromFrame) {
            self::$translateMode = true;
        }
        return self::$translateMode;
    }

    // cookie first, then the browser's languages, then english
    private static function PickLocale(): string
    {
        $available = self::Locales();

        if (self::TranslateMode()) {
            return $_COOKIE[self::$translateCookieName];
        }

        $cookie = $_COOKIE[self::$cookieName] ?? null;
        if ($cookie !== null && in_array($cookie, $available, true)) {
            return $cookie;
        }

        $header = $_SERVER["HTTP_ACCEPT_LANGUAGE"] ?? "";
        foreach (explode(",", $header) as $part) {
            $tag = trim(explode(";", $part)[0]);
            if ($tag === "") continue;

            $match = Languages::Match($tag);
            if ($match !== null) return $match;
        }

        return self::$sourceLocale;
    }

    // the active locale's catalog, also sent to js
    public static function Messages(): array
    {
        if (self::$messages !== null) return self::$messages;

        self::$messages = [];
        $locale = self::Locale();
        if ($locale === self::$sourceLocale) return self::$messages;

        $path = self::$compiledDir . "/" . $locale . ".json";
        if (file_exists($path)) {
            self::$messages = json_decode(file_get_contents($path), true) ?? [];
        }
        return self::$messages;
    }

    // same id lingui generates: sha256 of message + unit separator + context, base64url, 6 chars
    public static function Id(string $message, ?string $context = null): string
    {
        $hash = hash("sha256", $message . "\x1F" . ($context ?? ""), true);
        $base64 = rtrim(strtr(base64_encode($hash), "+/", "-_"), "=");
        return substr($base64, 0, 6);
    }

    // translated plain text, not escaped
    public static function Text(string $message, ?array $values = null, ?string $context = null): string
    {
        $text = self::TranslateText($message, $values, $context);

        if (self::TranslateMode()) {
            return self::Mark(self::Id($message, $context), $text);
        }
        return $text;
    }

    // translate mode markers: \u{E002}id\u{E003}text\u{E004}, private use characters so they survive escaping
    // same as markMessage in i18n.js
    public static function Mark(string $id, string $text): string
    {
        return "\u{E002}" . $id . "\u{E003}" . $text . "\u{E004}";
    }

    private static function TranslateText(string $message, ?array $values, ?string $context): string
    {
        $messages = self::Messages();
        $id = self::Id($message, $context);

        if (self::Locale() === Languages::$debugCode) {
            $result = self::Format(self::$sourceLocale, self::Scramble($message), $values);
            if ($result === null) $result = $message;
            return $id . " " . $result;
        }

        if (isset($messages[$id])) {
            $result = self::Format(self::Locale(), $messages[$id], $values);
            if ($result !== null) return $result;
        }

        $result = self::Format(self::$sourceLocale, $message, $values);
        if ($result !== null) return $result;

        return $message;
    }

    // translated and html escaped, <0>...</0> in the message wraps in $tags[0], <0/> drops $tags[0] in as is
    public static function Html(string $message, ?array $values = null, ?string $context = null, array $tags = []): string
    {
        // values can't sneak in their own tag markers
        if ($values !== null) {
            foreach ($values as $key => $value) {
                if (is_string($value)) {
                    $values[$key] = str_replace(["\u{E000}", "\u{E001}"], "", $value);
                }
            }
        }

        $text = self::Text($message, $values, $context);

        // tags get swapped to markers so they survive escaping
        $text = preg_replace('/<(\/?)(\d+)(\/?)>/', "\u{E000}$1$2$3\u{E001}", $text);
        $html = htmlspecialchars($text, ENT_QUOTES);

        return preg_replace_callback('/\x{E000}(\/?)(\d+)(\/?)\x{E001}/u', function ($match) use ($tags) {
            $index = (int)$match[2];
            if (!isset($tags[$index])) return "";

            $open = $tags[$index];

            // <0/> drops the tag's markup in as is (an element built elsewhere)
            if ($match[3] === "/") return $open;
            if ($match[1] !== "/") return $open;

            // closing, close every element the opening markup opened
            preg_match_all('/<\s*([a-zA-Z0-9-]+)/', $open, $names);
            $close = "";
            foreach (array_reverse($names[1]) as $name) {
                $close .= "</" . $name . ">";
            }
            return $close;
        }, $html);
    }

    // debug language: swaps the words in an icu message, leaves placeholders, plural keys and tags alone
    public static array $debugWords = ["test1_php", "test1_php", "test1_php", "test1_php"];

    public static function Scramble(string $message): string
    {
        $i = 0;
        return self::ScrambleText($message, $i, false);
    }

    // plain text up to the end, or up to the closing } when inside a plural/select option
    private static function ScrambleText(string $message, int &$i, bool $nested): string
    {
        $out = "";
        $text = "";
        while ($i < strlen($message)) {
            $char = $message[$i];

            if ($char === "}" && $nested) break;

            if ($char === "{") {
                $out .= self::ScrambleWords($text);
                $text = "";
                $out .= self::ScrambleArgument($message, $i);
                continue;
            }

            $text .= $char;
            $i++;
        }
        return $out . self::ScrambleWords($text);
    }

    // {name}, {name, number} or {name, plural, one {...} other {...}}
    private static function ScrambleArgument(string $message, int &$i): string
    {
        $start = $i;
        $i++;
        while ($i < strlen($message) && $message[$i] !== "," && $message[$i] !== "}") $i++;
        if ($i >= strlen($message) || $message[$i] === "}") {
            $i++;
            return substr($message, $start, $i - $start);
        }

        $i++;
        while ($i < strlen($message) && $message[$i] !== "," && $message[$i] !== "}") $i++;
        if ($i >= strlen($message) || $message[$i] === "}") {
            $i++;
            return substr($message, $start, $i - $start);
        }

        // options, each key followed by a {message}
        $i++;
        $out = substr($message, $start, $i - $start);
        while ($i < strlen($message) && $message[$i] !== "}") {
            if ($message[$i] === "{") {
                $i++;
                $out .= "{" . self::ScrambleText($message, $i, true) . "}";
                $i++;
                continue;
            }
            $out .= $message[$i];
            $i++;
        }
        $i++;
        return $out . "}";
    }

    private static function ScrambleWords(string $text): string
    {
        return preg_replace_callback('/[a-zA-Z]+/', function ($match) {
            $word = $match[0];

            $hash = 0;
            for ($c = 0; $c < strlen($word); $c++) {
                $hash = ($hash * 31 + ord(strtolower($word[$c]))) % 2147483647;
            }
            $replacement = self::$debugWords[$hash % count(self::$debugWords)];

            if (strtoupper($word) === $word && strlen($word) > 1) return strtoupper($replacement);
            if (ctype_upper($word[0])) return ucfirst($replacement);
            return $replacement;
        }, $text);
    }

    private static function Format(string $locale, string $pattern, ?array $values): ?string
    {
        // nothing icu could change
        if (!str_contains($pattern, "{") && !str_contains($pattern, "'")) {
            return $pattern;
        }

        $formatter = MessageFormatter::create($locale, $pattern);
        if ($formatter === null) {
            error_log("bad icu message for $locale: $pattern");
            return null;
        }

        $result = $formatter->format($values ?? []);
        if ($result === false) {
            error_log("couldn't format icu message for $locale: " . $formatter->getErrorMessage());
            return null;
        }
        return $result;
    }

    // moves the lang repo to the latest weblate commit, leaves it alone if that would overwrite local changes
    public static function Pull(): string
    {
        $dir = escapeshellarg(self::$poDir);
        $branch = escapeshellarg(self::$repoBranch);

        exec("git -C $dir fetch origin $branch 2>&1", $output, $code);
        if ($code !== 0) {
            return "fetch failed: " . implode("\n", $output);
        }

        $output = [];
        exec("git -C $dir checkout -q --detach FETCH_HEAD 2>&1", $output, $code);
        if ($code !== 0) {
            return "checkout failed, using local files: " . implode("\n", $output);
        }

        return "lang repo at " . trim(shell_exec("git -C $dir rev-parse --short HEAD"));
    }

    // po files into {id: message} json, returns message counts per locale
    public static function Compile(): array
    {
        if (!is_dir(self::$compiledDir)) {
            mkdir(self::$compiledDir, 0775, true);
        }

        $counts = [];
        foreach (self::Locales() as $locale) {
            if ($locale === self::$sourceLocale) continue;

            $path = self::$poDir . "/" . $locale . ".po";
            if (!file_exists($path)) continue;

            $messages = self::ParsePo($path);
            file_put_contents(self::$compiledDir . "/" . $locale . ".json", json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $counts[$locale] = count($messages);
        }
        return $counts;
    }

    // weblate's source units into Translations_Units, so /translate can go between lingui ids and weblate checksums
    // checksums are the same in every language, so english covers all of them
    public static function SyncUnits(): int
    {
        if (WEBLATE_TOKEN == null) {
            throw new \Exception("WEBLATE_TOKEN isn't set");
        }

        $url = WEBLATE_URL . "/api/translations/" . WEBLATE_PROJECT . "/" . WEBLATE_COMPONENT . "/" . self::$sourceLocale . "/units/?page_size=1000";
        $ids = [];

        while ($url !== null) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "Authorization: Token " . WEBLATE_TOKEN,
                "Accept: application/json",
            ]);
            $response = curl_exec($ch);
            $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

            if ($response === false || $status !== 200) {
                throw new \Exception("weblate units request failed ($status): " . curl_error($ch));
            }

            $data = json_decode($response, true);

            foreach ($data["results"] as $unit) {
                // id_hash doesn't survive json as a number, the checksum in web_url is the same thing as hex
                parse_str(parse_url($unit["web_url"], PHP_URL_QUERY) ?? "", $query);
                if (!isset($query["checksum"])) continue;

                $source = $unit["source"][0];
                $context = $unit["context"] ?? "";
                $id = self::Id($source, $context);

                Connection::execOperation(
                    "INSERT INTO `Translations_Units` (`Message_ID`, `Checksum`, `Source`, `Context`) VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE `Checksum` = VALUES(`Checksum`), `Source` = VALUES(`Source`), `Context` = VALUES(`Context`)",
                    "ssss", [$id, $query["checksum"], $source, $context]);

                $ids[] = $id;
            }

            $url = $data["next"];
        }

        // strings that were removed from the source
        if (count($ids) > 0) {
            $placeholders = implode(", ", array_fill(0, count($ids), "?"));
            Connection::execOperation(
                "DELETE FROM `Translations_Units` WHERE `Message_ID` NOT IN ($placeholders)",
                str_repeat("s", count($ids)), $ids);
        }

        return count($ids);
    }

    // translated, non fuzzy entries keyed by lingui id
    private static function ParsePo(string $path): array
    {
        $messages = [];
        $entry = self::EmptyPoEntry();
        $field = null;

        foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
            $line = trim($line);

            if ($line === "") {
                self::AddPoEntry($messages, $entry);
                $entry = self::EmptyPoEntry();
                $field = null;
                continue;
            }

            if (str_starts_with($line, "#,")) {
                if (str_contains($line, "fuzzy")) {
                    $entry["fuzzy"] = true;
                }
                continue;
            }

            // comments, references, obsolete #~ entries
            if (str_starts_with($line, "#")) continue;

            if (preg_match('/^(msgctxt|msgid|msgstr)\s+"(.*)"$/', $line, $match)) {
                $field = $match[1];
                $entry[$field] = stripcslashes($match[2]);
                continue;
            }

            // continuation of the previous string
            if ($field !== null && preg_match('/^"(.*)"$/', $line, $match)) {
                $entry[$field] .= stripcslashes($match[1]);
            }
        }
        self::AddPoEntry($messages, $entry);

        return $messages;
    }

    private static function EmptyPoEntry(): array
    {
        return ["msgctxt" => null, "msgid" => null, "msgstr" => null, "fuzzy" => false];
    }

    private static function AddPoEntry(array &$messages, array $entry): void
    {
        if ($entry["fuzzy"]) return;
        if ($entry["msgid"] === null || $entry["msgid"] === "") return;
        if ($entry["msgstr"] === null || $entry["msgstr"] === "") return;

        $messages[self::Id($entry["msgid"], $entry["msgctxt"])] = $entry["msgstr"];
    }
}
