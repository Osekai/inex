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
            "Code" => "zh_Hans",
            "EnglishName" => "Chinese (Simplified)",
            "Name" => "简体中文",
            "Flag" => "cn",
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
            "Code" => "fil",
            "EnglishName" => "Filipino",
            "Name" => "Filipino",
            "Flag" => "ph",
            "Experimental" => true,
        ],
        [
            "Code" => "fr",
            "EnglishName" => "French",
            "Name" => "Français",
            "Flag" => "fr",
            "Experimental" => true,
        ],
        [
            "Code" => "de",
            "EnglishName" => "German",
            "Name" => "Deutsch",
            "Flag" => "de",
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
            "Experimental" => true,
        ],
        [
            "Code" => "ja",
            "EnglishName" => "Japanese",
            "Name" => "日本語",
            "Flag" => "jp",
            "Experimental" => true,
        ],
        [
            "Code" => "ko",
            "EnglishName" => "Korean",
            "Name" => "한국어",
            "Flag" => "kr",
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
            "Experimental" => true,
        ],
        [
            "Code" => "pt_BR",
            "EnglishName" => "Portuguese (Brazil)",
            "Name" => "Português (Brasil)",
            "Flag" => "br",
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
            "Experimental" => true,
        ],
        [
            "Code" => "es",
            "EnglishName" => "Spanish",
            "Name" => "Español",
            "Flag" => "es",
            "Experimental" => true,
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
