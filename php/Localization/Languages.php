<?php
// ported from anthera: php/Localization/Languages.php

namespace Localization;

class Languages
{
    // flag svgs, named by the Flag field
    public static string $flagPath = "/assets/flags/4x3/";

    // shows message ids instead of text, only listed on dev
    public static string $debugCode = "debug";

    // Code matches the po file name in weblate, Experimental ones go under "show experimental" in the picker,
    // Hidden ones are left out of the picker and never auto-selected but still work everywhere else (credits etc)
    public static array $languages = [
        [
            "Code" => "en",
            "EnglishName" => "English",
            "Name" => "English",
            "Flag" => "gb",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "debug",
            "EnglishName" => "Message IDs",
            "Name" => "Debug",
            "Flag" => "xx",
            "Experimental" => true,
            "Hidden" => false,
        ],
        [
            "Code" => "ar",
            "EnglishName" => "Arabic",
            "Name" => "العربية",
            "Flag" => "arab",
            "Experimental" => true,
            "Hidden" => true,
        ],
        [
            "Code" => "bg",
            "EnglishName" => "Bulgarian",
            "Name" => "Български",
            "Flag" => "bg",
            "Experimental" => true,
            "Hidden" => true,
        ],
        [
            "Code" => "ca",
            "EnglishName" => "Catalan",
            "Name" => "Català",
            "Flag" => "es-ct",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "zh_Hans",
            "EnglishName" => "Chinese (Simplified)",
            "Name" => "简体中文",
            "Flag" => "cn",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "zh_Hant",
            "EnglishName" => "Chinese (Traditional)",
            "Name" => "繁體中文",
            "Flag" => "tw",
            "Experimental" => true,
            "Hidden" => false,
        ],
        [
            "Code" => "cs",
            "EnglishName" => "Czech",
            "Name" => "Čeština",
            "Flag" => "cz",
            "Experimental" => true,
            "Hidden" => true,
        ],
        [
            "Code" => "da",
            "EnglishName" => "Danish",
            "Name" => "Dansk",
            "Flag" => "dk",
            "Experimental" => true,
            "Hidden" => true,
        ],
        [
            "Code" => "nl",
            "EnglishName" => "Dutch",
            "Name" => "Nederlands",
            "Flag" => "nl",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "eo",
            "EnglishName" => "Esperanto",
            "Name" => "Esperanto",
            "Flag" => "eo",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "fil",
            "EnglishName" => "Filipino",
            "Name" => "Filipino",
            "Flag" => "ph",
            "Experimental" => true,
            "Hidden" => false,
        ],
        [
            "Code" => "fi",
            "EnglishName" => "Finnish",
            "Name" => "Suomi",
            "Flag" => "fi",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "fr",
            "EnglishName" => "French",
            "Name" => "Français",
            "Flag" => "fr",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "de",
            "EnglishName" => "German",
            "Name" => "Deutsch",
            "Flag" => "de",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "el",
            "EnglishName" => "Greek",
            "Name" => "Ελληνικά",
            "Flag" => "gr",
            "Experimental" => true,
            "Hidden" => true,
        ],
        [
            "Code" => "he",
            "EnglishName" => "Hebrew",
            "Name" => "עברית",
            "Flag" => "il",
            "Experimental" => true,
            "Hidden" => false,
        ],
        [
            "Code" => "hu",
            "EnglishName" => "Hungarian",
            "Name" => "Magyar",
            "Flag" => "hu",
            "Experimental" => true,
            "Hidden" => false,
        ],
        [
            "Code" => "ig",
            "EnglishName" => "Igbo",
            "Name" => "Asụsụ Igbo",
            "Flag" => "ng",
            "Experimental" => true,
            "Hidden" => true,
        ],
        [
            "Code" => "id",
            "EnglishName" => "Indonesian",
            "Name" => "Bahasa Indonesia",
            "Flag" => "id",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "it",
            "EnglishName" => "Italian",
            "Name" => "Italiano",
            "Flag" => "it",
            "Experimental" => true,
            "Hidden" => false,
        ],
        [
            "Code" => "ja",
            "EnglishName" => "Japanese",
            "Name" => "日本語",
            "Flag" => "jp",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "ko",
            "EnglishName" => "Korean",
            "Name" => "한국어",
            "Flag" => "kr",
            "Experimental" => true,
            "Hidden" => true,
        ],
        [
            "Code" => "ms",
            "EnglishName" => "Malay",
            "Name" => "Bahasa Melayu",
            "Flag" => "my",
            "Experimental" => true,
            "Hidden" => false,
        ],
        [
            "Code" => "nb_NO",
            "EnglishName" => "Norwegian",
            "Name" => "Norsk",
            "Flag" => "no",
            "Experimental" => true,
            "Hidden" => false,
        ],
        [
            "Code" => "pl",
            "EnglishName" => "Polish",
            "Name" => "Polski",
            "Flag" => "pl",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "pt_BR",
            "EnglishName" => "Portuguese (Brazil)",
            "Name" => "Português (Brasil)",
            "Flag" => "br",
            "Experimental" => true,
            "Hidden" => false,
        ],
        [
            "Code" => "pt_PT",
            "EnglishName" => "Portuguese (Portugal)",
            "Name" => "Português (Portugal)",
            "Flag" => "pt",
            "Experimental" => true,
            "Hidden" => true,
        ],
        [
            "Code" => "ro",
            "EnglishName" => "Romanian",
            "Name" => "Română",
            "Flag" => "ro",
            "Experimental" => true,
            "Hidden" => false,
        ],
        [
            "Code" => "ru",
            "EnglishName" => "Russian",
            "Name" => "Русский",
            "Flag" => "ru",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "sr",
            "EnglishName" => "Serbian",
            "Name" => "Српски",
            "Flag" => "rs",
            "Experimental" => true,
            "Hidden" => false,
        ],
        [
            "Code" => "es",
            "EnglishName" => "Spanish",
            "Name" => "Español",
            "Flag" => "es",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "es_MX",
            "EnglishName" => "Spanish (Mexico)",
            "Name" => "Español (México)",
            "Flag" => "mx",
            "Experimental" => true,
            "Hidden" => false,
        ],
        [
            "Code" => "sv",
            "EnglishName" => "Swedish",
            "Name" => "Svenska",
            "Flag" => "se",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "tr",
            "EnglishName" => "Turkish",
            "Name" => "Türkçe",
            "Flag" => "tr",
            "Experimental" => false,
            "Hidden" => false,
        ],
        [
            "Code" => "uk",
            "EnglishName" => "Ukrainian",
            "Name" => "Українська",
            "Flag" => "ua",
            "Experimental" => true,
            "Hidden" => true,
        ],
        [
            "Code" => "vi",
            "EnglishName" => "Vietnamese",
            "Name" => "Tiếng Việt",
            "Flag" => "vn",
            "Experimental" => true,
            "Hidden" => false,
        ],
        [
            "Code" => "cy",
            "EnglishName" => "Welsh",
            "Name" => "Cymraeg",
            "Flag" => "gb-wls",
            "Experimental" => true,
            "Hidden" => true,
        ],
    ];

    // browser languages that don't line up with a code by themselves
    public static array $aliases = [
        "no" => "nb_NO",
        "nn" => "nb_NO",
        "tl" => "fil",
    ];

    public static function DebugEnabled(): bool
    {
        return INSTANCE == "dev";
    }

    // the list minus the debug language when not on dev
    public static function Visible(): array
    {
        $languages = [];
        foreach (self::$languages as $language) {
            if ($language["Code"] === self::$debugCode && !self::DebugEnabled()) continue;
            $languages[] = $language;
        }
        return $languages;
    }

    public static function Get(string $code): ?array
    {
        foreach (self::Visible() as $language) {
            if ($language["Code"] === $code) return $language;
        }
        return null;
    }

    public static function Codes(): array
    {
        return array_column(self::Visible(), "Code");
    }

    // codes we're allowed to pick from the browser's languages, experimental ones need picking by hand
    public static function AutoCodes(): array
    {
        $codes = [];
        foreach (self::Visible() as $language) {
            if ($language["Hidden"]) continue;
            if ($language["Experimental"]) continue;
            $codes[] = $language["Code"];
        }
        return $codes;
    }

    // best language for a browser tag like pt-PT or zh-CN, null if nothing is close
    public static function Match(string $tag): ?string
    {
        $tag = str_replace("-", "_", trim($tag));
        $codes = self::AutoCodes();

        foreach ($codes as $code) {
            if (strcasecmp($code, $tag) === 0) return $code;
        }

        $primary = strtolower(explode("_", $tag)[0]);
        if (isset(self::$aliases[$primary]) && in_array(self::$aliases[$primary], $codes, true)) {
            return self::$aliases[$primary];
        }

        // traditional chinese readers shouldn't land on simplified
        if ($primary === "zh" && preg_match('/^zh_(hant|tw|hk|mo)/i', $tag)) {
            if (in_array("zh_Hant", $codes, true)) return "zh_Hant";
            return null;
        }

        // es-419, es-AR, es-CO... are latin american spanish, plain es and es-ES stay on spain
        if ($primary === "es" && strcasecmp($tag, "es") !== 0 && strcasecmp($tag, "es_ES") !== 0) {
            if (in_array("es_MX", $codes, true)) return "es_MX";
        }

        foreach ($codes as $code) {
            if (strtolower($code) === $primary) return $code;
        }

        // pt -> pt_BR, zh -> zh_Hans
        foreach ($codes as $code) {
            if (strtolower(explode("_", $code)[0]) === $primary) return $code;
        }

        return null;
    }

    // the list with flag urls, for the picker
    public static function All(): array
    {
        $languages = [];
        foreach (self::Visible() as $language) {
            $language["FlagUrl"] = self::$flagPath . $language["Flag"] . ".svg";
            $languages[] = $language;
        }
        return $languages;
    }
}
