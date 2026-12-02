<?php
// ported from anthera: php/Localization/functions.php

use Localization\Translations;

// translated and html escaped, <0>link</0> in the message wraps in $tags[0], <0/> drops $tags[0] in as is
// message and context have to be plain string literals so the extractor can find them
function tr(string $message, ?array $values = null, ?string $context = null, array $tags = []): string
{
    return Translations::Html($message, $values, $context, $tags);
}

// translated plain text, for places that aren't html or escape it themselves (meta, json)
function trText(string $message, ?array $values = null, ?string $context = null): string
{
    return Translations::Text($message, $values, $context);
}
