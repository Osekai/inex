<?php

namespace Localization;

use Database\Connection;

// medal solutions come from the database, so they get their own weblate component (in the same lang repo).
// prod builds a pot from Medals_Data and uploads it, weblate commits it and msgmerges the po files, UpdateTranslations pulls them back
class MedalSolutions
{
    // folder in the lang repo
    public static string $dirName = "medal-solutions";

    private static ?array $messages = null;

    // context keeps each solution tied to its medal, so an edited solution leaves the old translation as fuzzy instead of dropping it
    public static function Context(int $medalId): string
    {
        return "medal " . $medalId;
    }

    // windows line endings and stray whitespace from the editor show up as noise in weblate (red markers).
    // used for both the pot and lookups so the ids line up
    public static function Normalise(string $solution): string
    {
        $solution = str_replace("\r\n", "\n", $solution);
        $solution = str_replace("\r", "\n", $solution);
        // trailing spaces on each line
        $solution = preg_replace('/[ \t]+\n/', "\n", $solution);
        return trim($solution);
    }

    public static function BuildPot(): string
    {
        $medals = Connection::execSimpleSelect("
        SELECT Medals_Data.Medal_ID, Medals_Data.Name, Medals_Configuration.Solution
        FROM Medals_Data
        INNER JOIN Medals_Configuration ON Medals_Configuration.Medal_ID = Medals_Data.Medal_ID
        WHERE Medals_Configuration.Solution IS NOT NULL AND Medals_Configuration.Solution != ''
        ORDER BY Medals_Data.Medal_ID
        ");

        $pot = "msgid \"\"\n";
        $pot .= "msgstr \"\"\n";
        $pot .= "\"MIME-Version: 1.0\\n\"\n";
        $pot .= "\"Content-Type: text/plain; charset=utf-8\\n\"\n";
        $pot .= "\"Content-Transfer-Encoding: 8bit\\n\"\n";

        foreach ($medals as $medal) {
            $solution = self::Normalise($medal['Solution']);
            // an empty msgid would clash with the header
            if ($solution === "") continue;

            $pot .= "\n";
            // shows up in weblate so translators know which medal it is
            $pot .= "#. " . str_replace(["\r", "\n"], " ", $medal['Name']) . "\n";
            $pot .= "msgctxt " . self::PoString(self::Context($medal['Medal_ID'])) . "\n";
            $pot .= "msgid " . self::PoString($solution) . "\n";
            $pot .= "msgstr \"\"\n";
        }

        return $pot;
    }

    // a po string, split on newlines like gettext does
    private static function PoString(string $text): string
    {
        $lines = explode("\n", $text);
        $parts = [];

        foreach ($lines as $i => $line) {
            $line = str_replace(["\\", "\"", "\r", "\t"], ["\\\\", "\\\"", "\\r", "\\t"], $line);
            if ($i < count($lines) - 1) {
                $line .= "\\n";
            }
            if ($line !== "") {
                $parts[] = "\"" . $line . "\"";
            }
        }

        if (count($parts) === 0) {
            return "\"\"";
        }
        if (count($parts) === 1) {
            return $parts[0];
        }
        return "\"\"\n" . implode("\n", $parts);
    }

    // uploads the pot as weblate's source strings, skips it if nothing changed since the last upload
    public static function Push(): string
    {
        if (!WEBLATE_PUSH_SOURCES) {
            return "WEBLATE_PUSH_SOURCES isn't set, skipping (prod only)";
        }
        if (WEBLATE_TOKEN == null) {
            throw new \Exception("WEBLATE_TOKEN isn't set");
        }

        $pot = self::BuildPot();
        $hash = hash("sha256", $pot);

        $dir = Translations::$compiledDir . "/" . self::$dirName;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $hashPath = $dir . "/uploaded.sha256";

        if (file_exists($hashPath) && trim(file_get_contents($hashPath)) === $hash) {
            return "no solution changes since the last upload";
        }

        $url = WEBLATE_URL . "/api/translations/" . WEBLATE_PROJECT . "/" . WEBLATE_SOLUTIONS_COMPONENT . "/" . Translations::$sourceLocale . "/file/";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Token " . WEBLATE_TOKEN,
            "Accept: application/json",
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, [
            "file" => new \CURLStringFile($pot, "messages.pot", "text/x-gettext-translation"),
            "method" => "source",
        ]);
        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        if ($response === false || $status < 200 || $status >= 300) {
            throw new \Exception("weblate source upload failed ($status): " . ($response === false ? curl_error($ch) : $response));
        }

        // only remembered once weblate took it, so a failed upload gets retried next run
        file_put_contents($hashPath, $hash);

        return "uploaded solutions to weblate: " . $response;
    }

    // po files into {id: message} json, same as Translations::Compile but for the solutions folder
    public static function Compile(): array
    {
        $outDir = Translations::$compiledDir . "/" . self::$dirName;
        if (!is_dir($outDir)) {
            mkdir($outDir, 0775, true);
        }

        $counts = [];
        foreach (Translations::Locales() as $locale) {
            if ($locale === Translations::$sourceLocale) continue;

            $path = Translations::$poDir . "/" . self::$dirName . "/" . $locale . ".po";
            if (!file_exists($path)) continue;

            $messages = Translations::ParsePo($path);
            file_put_contents($outDir . "/" . $locale . ".json", json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $counts[$locale] = count($messages);
        }
        return $counts;
    }

    // the solution in the active locale, null if there's no translation for this exact text.
    // ids include the source text, so a solution edited since it was translated falls back to english
    public static function Translate(int $medalId, ?string $solution): ?string
    {
        if ($solution === null || $solution === "") return null;

        $messages = self::Messages();
        $id = Translations::Id(self::Normalise($solution), self::Context($medalId));

        return $messages[$id] ?? null;
    }

    private static function Messages(): array
    {
        if (self::$messages !== null) return self::$messages;

        self::$messages = [];
        $locale = Translations::Locale();
        if ($locale === Translations::$sourceLocale) return self::$messages;
        if ($locale === Languages::$debugCode) return self::$messages;

        $path = Translations::$compiledDir . "/" . self::$dirName . "/" . $locale . ".json";
        if (file_exists($path)) {
            self::$messages = json_decode(file_get_contents($path), true) ?? [];
        }
        return self::$messages;
    }
}
