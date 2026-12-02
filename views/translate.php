<?php

use Localization\Translate;
use Site\Embed;

// translator tooling, kept in english like the admin pages
Embed::SetTitle("Osekai • Translate");
Embed::SetDescription("Translate Osekai with Weblate and the site side by side");
?>
<script>
    window.be.translate = <?= json_encode([
        "weblate" => WEBLATE_URL,
        "weblatePath" => "/translate/" . WEBLATE_PROJECT . "/" . WEBLATE_COMPONENT . "/",
        "data" => Translate::PageData(),
    ]) ?>;
</script>
<div class="translate-page" id="translate-page"></div>
