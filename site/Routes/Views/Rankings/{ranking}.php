<?php

use Site\DataControllers\Rankings;
use Tirian\Frontend\Embed;
use Tirian\Frontend\View;
use Tirian\Routing;

$ranking = Routing::$arguments["ranking"];
if (!in_array($ranking, Rankings::PAGES, true)) {
    return 404;
}

View::Layout("Base");
View::Script("Rankings");

switch ($ranking) {
    case "medals_users":
        Embed::SetTitle("Osekai Rankings / " . trText("Medals") . " / " . trText("Users"));
        Embed::SetDescription(trText("users ranked by how many medals they have!"));
        break;

    case "medals_rarity":
        Embed::SetTitle("Osekai Rankings / " . trText("Medals") . " / " . trText("Rarity"));
        Embed::SetDescription(trText("medals ranked by rarity"));
        break;

    case "pp":
        Embed::SetTitle("Osekai Rankings / All Mode / pp");
        Embed::SetDescription(trText("users ranked by pp - total and standard deviated!"));
        break;

    case "level":
        Embed::SetTitle("Osekai Rankings / All Mode / " . trText("Level"));
        Embed::SetDescription(trText("users ranked by level - total and standard deviated!"));
        break;

    case "accuracy":
        Embed::SetTitle("Osekai Rankings / All Mode / " . trText("Accuracy"));
        Embed::SetDescription(trText("users ranked by accuracy - total and standard deviated!"));
        break;

    case "replays":
        Embed::SetTitle("Osekai Rankings / All Mode / " . trText("Replays"));
        Embed::SetDescription(trText("users ranked by replays watched"));
        break;

    case "mapsets":
        Embed::SetTitle("Osekai Rankings / " . trText("Mappers") . " / " . trText("Mapsets"));
        Embed::SetDescription(trText("users ranked by mapsets"));
        break;

    case "subscribers":
        Embed::SetTitle("Osekai Rankings / " . trText("Mappers") . " / " . trText("Subscribers"));
        Embed::SetDescription(trText("users ranked by subscribers"));
        break;

    case "badges":
        Embed::SetTitle("Osekai Rankings / " . trText("Badges") . " / " . trText("Badges"));
        Embed::SetDescription(trText("users ranked by badges"));
        break;

    case "playtime":
        Embed::SetTitle("Osekai Rankings / All Mode / " . trText("Playtime"));
        Embed::SetDescription(trText("users ranked by playtime - total and standard deviated!"));
        break;
}

?>
<div class="rankings__outer">
    <div class="list__area">

        <div class="list__bar" id="categories-outer" bug="rankings/categories">
            <button class="pages-toggle" id="pages-toggle">
                <i data-lucide="menu"></i>
                <span id="pages-toggle-text"><?= tr("Rankings") ?></span>
                <i data-lucide="chevron-down"></i>
            </button>
            <div class="pages" id="pages">

            </div>
        </div>
        <div class="list__bar-outer">
            <div class="list__bar list__bar-options">
                <div id="ranking-options-area" bug="rankings/options">

                </div>
                <pagination-el link-id="ranking"></pagination-el>
                <div bug="rankings/search" class="rankings-search-combo">
                    <searchable-dropdown id="searchtype-dropdown" searchable="false"></searchable-dropdown>
                    <div class="input-icon-container">
                        <i data-lucide="search"></i>
                        <input type="text" class="input" placeholder="<?= tr("Search") ?>" id="search-bar">
                    </div>
                </div>
            </div>
        </div>
        <div class="list__content">
            <div id="ranking-table-area" bug="rankings/table">

            </div>
            <pagination-el link-id="ranking" primary></pagination-el>
        </div>
    </div>
</div>
<div class="footer">
    <div class="center">
        <?php View::Partial("Footer"); ?>
    </div>
</div>
