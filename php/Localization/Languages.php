<?php
// ported from anthera: php/Localization/Languages.php

namespace Localization;

class Languages
{
    // flag svgs, named by the Flag field
    public static string $flagPath = "/public/static/assets/flags/4x3/";

    // shows message ids instead of text, only listed on dev
    public static string $debugCode = "debug";

    // Code matches the po file name in weblate, Experimental ones get a badge in the picker
    public static array $languages = [
        [
            "Code" => "en",
            "EnglishName" => "English",
            "Name" => "English",
            "Flag" => "gb",
            "Experimental" => false,
        ],
        [
            "Code" => "debug",
            "EnglishName" => "Message IDs",
            "Name" => "Debug",
            "Flag" => "xx",
            "Experimental" => true,
        ],
        [
            "Code" => "ar",
            "EnglishName" => "Arabic",
            "Name" => "العربية",
            "Flag" => "arab",
            "Experimental" => true,
        ],
        [
            "Code" => "bg",
            "EnglishName" => "Bulgarian",
            "Name" => "Български",
            "Flag" => "bg",
            "Experimental" => true,
        ],
        [
            "Code" => "ca",
            "EnglishName" => "Catalan",
            "Name" => "Català",
            "Flag" => "es-ct",
            "Experimental" => true,
        ],
        [
            "Code" => "zh_Hans",
            "EnglishName" => "Chinese (Simplified)",
            "Name" => "简体中文",
            "Flag" => "cn",
            "Experimental" => false,
        ],
        [
            "Code" => "zh_Hant",
            "EnglishName" => "Chinese (Traditional)",
            "Name" => "繁體中文",
            "Flag" => "tw",
            "Experimental" => true,
        ],
        [
            "Code" => "cs",
            "EnglishName" => "Czech",
            "Name" => "Čeština",
            "Flag" => "cz",
            "Experimental" => true,
        ],
        [
            "Code" => "da",
            "EnglishName" => "Danish",
            "Name" => "Dansk",
            "Flag" => "dk",
            "Experimental" => true,
        ],
        [
            "Code" => "nl",
            "EnglishName" => "Dutch",
            "Name" => "Nederlands",
            "Flag" => "nl",
            "Experimental" => false,
        ],
        [
            "Code" => "eo",
            "EnglishName" => "Esperanto",
            "Name" => "Esperanto",
            "Flag" => "eo",
            "Experimental" => true,
        ],
        [
            "Code" => "fil",
            "EnglishName" => "Filipino",
            "Name" => "Filipino",
            "Flag" => "ph",
            "Experimental" => true,
        ],
        [
            "Code" => "fi",
            "EnglishName" => "Finnish",
            "Name" => "Suomi",
            "Flag" => "fi",
            "Experimental" => true,
        ],
        [
            "Code" => "fr",
            "EnglishName" => "French",
            "Name" => "Français",
            "Flag" => "fr",
            "Experimental" => false,
        ],
        [
            "Code" => "de",
            "EnglishName" => "German",
            "Name" => "Deutsch",
            "Flag" => "de",
            "Experimental" => false,
        ],
        [
            "Code" => "el",
            "EnglishName" => "Greek",
            "Name" => "Ελληνικά",
            "Flag" => "gr",
            "Experimental" => true,
        ],
        // hebrew held back for now
        // [
        //     "Code" => "he",
        //     "EnglishName" => "Hebrew",
        //     "Name" => "עברית",
        //     "Flag" => "il",
        //     "Experimental" => true,
        // ],
        [
            "Code" => "hu",
            "EnglishName" => "Hungarian",
            "Name" => "Magyar",
            "Flag" => "hu",
            "Experimental" => true,
        ],
        [
            "Code" => "ig",
            "EnglishName" => "Igbo",
            "Name" => "Asụsụ Igbo",
            "Flag" => "ng",
            "Experimental" => true,
        ],
        [
            "Code" => "id",
            "EnglishName" => "Indonesian",
            "Name" => "Bahasa Indonesia",
            "Flag" => "id",
            "Experimental" => false,
        ],
        [
            "Code" => "it",
            "EnglishName" => "Italian",
            "Name" => "Italiano",
            "Flag" => "it",
            "Experimental" => true,
        ],
        [
            "Code" => "ja",
            "EnglishName" => "Japanese",
            "Name" => "日本語",
            "Flag" => "jp",
            "Experimental" => false,
        ],
        [
            "Code" => "ko",
            "EnglishName" => "Korean",
            "Name" => "한국어",
            "Flag" => "kr",
            "Experimental" => true,
        ],
        [
            "Code" => "ms",
            "EnglishName" => "Malay",
            "Name" => "Bahasa Melayu",
            "Flag" => "my",
            "Experimental" => true,
        ],
        [
            "Code" => "nb_NO",
            "EnglishName" => "Norwegian",
            "Name" => "Norsk",
            "Flag" => "no",
            "Experimental" => true,
        ],
        [
            "Code" => "pl",
            "EnglishName" => "Polish",
            "Name" => "Polski",
            "Flag" => "pl",
            "Experimental" => false,
        ],
        [
            "Code" => "pt_BR",
            "EnglishName" => "Portuguese (Brazil)",
            "Name" => "Português (Brasil)",
            "Flag" => "br",
            "Experimental" => true,
        ],
        [
            "Code" => "pt_PT",
            "EnglishName" => "Portuguese (Portugal)",
            "Name" => "Português (Portugal)",
            "Flag" => "pt",
            "Experimental" => true,
        ],
        [
            "Code" => "ro",
            "EnglishName" => "Romanian",
            "Name" => "Română",
            "Flag" => "ro",
            "Experimental" => true,
        ],
        [
            "Code" => "ru",
            "EnglishName" => "Russian",
            "Name" => "Русский",
            "Flag" => "ru",
            "Experimental" => false,
        ],
        [
            "Code" => "sr",
            "EnglishName" => "Serbian",
            "Name" => "Српски",
            "Flag" => "rs",
            "Experimental" => true,
        ],
        [
            "Code" => "es",
            "EnglishName" => "Spanish",
            "Name" => "Español",
            "Flag" => "es",
            "Experimental" => false,
        ],
        [
            "Code" => "es_MX",
            "EnglishName" => "Spanish (Mexico)",
            "Name" => "Español (México)",
            "Flag" => "mx",
            "Experimental" => true,
        ],
        [
            "Code" => "sv",
            "EnglishName" => "Swedish",
            "Name" => "Svenska",
            "Flag" => "se",
            "Experimental" => true,
        ],
        [
            "Code" => "tr",
            "EnglishName" => "Turkish",
            "Name" => "Türkçe",
            "Flag" => "tr",
            "Experimental" => true,
        ],
        [
            "Code" => "uk",
            "EnglishName" => "Ukrainian",
            "Name" => "Українська",
            "Flag" => "ua",
            "Experimental" => true,
        ],
        [
            "Code" => "vi",
            "EnglishName" => "Vietnamese",
            "Name" => "Tiếng Việt",
            "Flag" => "vn",
            "Experimental" => true,
        ],
        [
            "Code" => "cy",
            "EnglishName" => "Welsh",
            "Name" => "Cymraeg",
            "Flag" => "gb-wls",
            "Experimental" => true,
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

    // best language for a browser tag like pt-PT or zh-CN, null if nothing is close
    public static function Match(string $tag): ?string
    {
        $tag = str_replace("-", "_", trim($tag));
        $codes = self::Codes();

        foreach ($codes as $code) {
            if (strcasecmp($code, $tag) === 0) return $code;
        }

        $primary = strtolower(explode("_", $tag)[0]);
        if (isset(self::$aliases[$primary])) return self::$aliases[$primary];

        // traditional chinese readers shouldn't land on simplified
        if ($primary === "zh" && preg_match('/^zh_(hant|tw|hk|mo)/i', $tag)) {
            if (self::Get("zh_Hant") !== null) return "zh_Hant";
            return null;
        }

        // es-419, es-AR, es-CO... are latin american spanish, plain es and es-ES stay on spain
        if ($primary === "es" && strcasecmp($tag, "es") !== 0 && strcasecmp($tag, "es_ES") !== 0) {
            $latinAmerican = self::Match("es_MX");
            if ($latinAmerican !== null) return $latinAmerican;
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
