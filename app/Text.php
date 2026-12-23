<?php

namespace App;

class Text
{
    // takes out control and invisible characters, line breaks and tabs can stay
    static function Clean($text)
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        return trim(preg_replace('/[\x{00}-\x{08}\x{0B}\x{0C}\x{0E}-\x{1F}\x{7F}\x{115F}\x{1160}\x{200B}-\x{200D}\x{3164}\x{FEFF}\x{FFA0}]/u', "", mb_scrub($text, "UTF-8")));
    }
}
