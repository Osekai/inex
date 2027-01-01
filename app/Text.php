<?php

namespace App;

use Tirian\Frontend\DiscordCard;

class Text
{
    // takes out control and invisible characters, line breaks and tabs can stay
    static function Clean($text)
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        return trim(preg_replace('/[\x{00}-\x{08}\x{0B}\x{0C}\x{0E}-\x{1F}\x{7F}\x{115F}\x{1160}\x{200B}-\x{200D}\x{3164}\x{FEFF}\x{FFA0}]/u', "", mb_scrub($text, "UTF-8")));
    }

    static function Plain($html, $length = null)
    {
        // markdown turns the < of a style into &lt;
        $html = preg_replace('#(?:<|&lt;)(style|script|comments-section)\b.*?(?:<|&lt;)/\1>#is', "", (string)$html);
        $html = preg_replace('#</star-rating>#i', "★", $html);
        $html = preg_replace('#<br[^>]*>|</(p|div|h[1-6]|li|blockquote|pre|tr|solution-note|stable-difference)>#i', "\n", $html);
        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, "UTF-8");
        $plain = preg_replace('/[^\S\n]+/u', " ", $plain);
        $plain = trim(preg_replace('/ ?\n\s*/u', "\n", $plain));

        if ($length !== null && mb_strlen($plain) > $length) {
            $plain = rtrim(mb_substr($plain, 0, $length - 1)) . "…";
        }
        return $plain;
    }

    static function DiscordBlocks($html)
    {
        // markdown turns the < of a style into &lt;
        $html = preg_replace('#(?:<|&lt;)(style|script|comments-section)\b.*?(?:<|&lt;)/\1>#is', "", (string)$html);
        // same as SolutionElements.js
        $labels = [
            "important" => trText("Important"),
            "advice" => trText("Advice"),
            "extra" => trText("Extra Info"),
        ];
        $wraps = ["b" => "**", "strong" => "**", "i" => "*", "em" => "*", "u" => "__", "s" => "~~", "del" => "~~"];

        $blocks = [];
        $text = "";
        $label = "";
        // links and code can't have escaped text in them
        $raw = null;
        $href = "";
        $number = null;
        $heading = false;

        $flush = function ($quote) use (&$blocks, &$text, &$label) {
            $text = preg_replace('/[^\S\n]+/u', " ", $text);
            $text = trim(preg_replace('/ ?\n\s*/u', "\n", $text));
            if ($text !== "") {
                if ($quote && $label !== "") {
                    $text = "### " . $label . "\n" . $text;
                }
                if ($quote) {
                    $text = "> " . str_replace("\n", "\n> ", $text);
                }
                $blocks[] = $text;
            }
            $text = "";
            $label = "";
        };

        foreach (preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE) as $piece) {
            if (!preg_match('#^<(/?)([a-z][a-z0-9-]*)([^>]*)>$#i', $piece, $match)) {
                $piece = preg_replace('/\s+/u', " ", html_entity_decode($piece, ENT_QUOTES | ENT_HTML5, "UTF-8"));
                if ($raw !== null) {
                    $raw .= $piece;
                } else {
                    $text .= DiscordCard::Escape($piece);
                }
                continue;
            }
            $closing = $match[1] === "/";
            $tag = strtolower($match[2]);
            $attributes = $match[3];

            if ($tag === "solution-note" || $tag === "stable-difference") {
                $flush($closing);
                if (!$closing && $tag === "stable-difference") {
                    $label = trText("Stable Differences");
                }
                foreach ($labels as $attribute => $name) {
                    if (!$closing && preg_match('/\b' . $attribute . '\b/i', $attributes)) {
                        $label = $name;
                    }
                }
            } elseif ($tag === "a" || $tag === "code") {
                if (!$closing) {
                    $raw = "";
                    $href = "";
                    if (preg_match('/href="([^"]*)"/i', $attributes, $link)) {
                        $href = html_entity_decode($link[1], ENT_QUOTES | ENT_HTML5, "UTF-8");
                    }
                } elseif ($raw !== null) {
                    if ($tag === "code") {
                        $text .= "`" . str_replace("`", "'", $raw) . "`";
                    } elseif (preg_match('#^https?://#i', $href)) {
                        $text .= DiscordCard::Link($raw, str_replace([" ", ")"], ["%20", "%29"], $href));
                    } else {
                        $text .= DiscordCard::Escape($raw);
                    }
                    $raw = null;
                }
            } elseif ($raw !== null) {
                continue;
            } elseif (isset($wraps[$tag])) {
                if (!$closing && str_contains($attributes, "font-size")) {
                    $heading = true;
                    $text .= "\n## ";
                } elseif ($closing && $heading) {
                    $heading = false;
                    $text .= "\n";
                } elseif (!$heading) {
                    $text .= $wraps[$tag];
                }
            } elseif ($tag === "star-rating" && $closing) {
                $text .= "★";
            } elseif (preg_match('/^h[1-6]$/', $tag)) {
                $text .= "\n";
                if (!$closing) {
                    $text .= "### ";
                }
            } elseif ($tag === "ol") {
                $number = null;
                if (!$closing) {
                    $number = 1;
                }
            } elseif ($tag === "li" && !$closing) {
                if ($number !== null) {
                    $text .= "\n" . $number . ". ";
                    $number++;
                } else {
                    $text .= "\n- ";
                }
            } elseif (($tag === "td" || $tag === "th") && $closing) {
                $text .= " · ";
            } elseif ($tag === "tr" && $closing) {
                $text = preg_replace('/ · $/u', "", $text) . "\n";
            } elseif (in_array($tag, ["br", "p", "div", "li", "blockquote", "pre", "table"], true)) {
                $text .= "\n";
            }
        }
        $flush(false);
        return $blocks;
    }
}
