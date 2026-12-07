<?php

use Localization\Translate;
use Site\Apps;
use Site\Embed;

// translator tooling, kept in english like the admin pages
Embed::SetTitle("Osekai • Translate");
Embed::SetDescription("Translate Osekai with Weblate and the site side by side");

setcookie("allow_archive", "true", time() + (86400 * 365), "/");
?>
<script>
    window.be.translate = <?= json_encode([
        "weblate" => WEBLATE_URL,
        "weblatePath" => "/translate/" . WEBLATE_PROJECT . "/" . WEBLATE_COMPONENT . "/",
        "data" => Translate::PageData(),
        "apps" => Apps::All(),
    ]) ?>;
</script>
<div class="translate-page" id="translate-page"></div>
