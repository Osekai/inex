<?php

use Site\DataControllers\Medals;
use Tirian\Database\Connection;
use Tirian\Frontend\Embed;
use Tirian\Frontend\View;
use Tirian\Plugins\Translations\Translations;

// no layout: the page has no navbar or footer
Embed::SetSiteName("Osekai");
Embed::AddTags("achievements,osekai,solutions,tips,osu,medals,solution,osu!,osugame,game");
Embed::SetTitle(trText("Medals required for Retro Achiever"));
Embed::SetDescription(trText('A list of every medal required for the "Retro Achiever" medal on the osu! Medal Hunters Discord server!'));

// ported from eclipse: omh/retro_achiever
$retroMedals = [
    "Video Game Pack vol.1",
    "Video Game Pack vol.2",
    "Video Game Pack vol.3",
    "Video Game Pack vol.4",
    "Anime Pack vol.1",
    "Anime Pack vol.2",
    "Anime Pack vol.3",
    "Anime Pack vol.4",
    "Internet! Pack vol.1",
    "Internet! Pack vol.2",
    "Internet! Pack vol.3",
    "Internet! Pack vol.4",
    "Rhythm Game Pack vol.1",
    "Rhythm Game Pack vol.2",
    "Rhythm Game Pack vol.3",
    "Rhythm Game Pack vol.4",
    "500 Combo",
    "750 Combo",
    "1,000 Combo",
    "2,000 Combo",
    "5,000 Plays",
    "15,000 Plays",
    "25,000 Plays",
    "50,000 Plays",
    "Catch 20,000 fruits",
    "Catch 200,000 fruits",
    "Catch 2,000,000 fruits",
    "30,000 Drum Hits",
    "300,000 Drum Hits",
    "3,000,000 Drum Hits",
    "40,000 Keys",
    "400,000 Keys",
    "4,000,000 Keys",
    "Don't let the bunny distract you!",
    "S-Ranker",
    "Most Improved",
    "Non-stop Dancer",
    "Consolation Prize",
    "Challenge Accepted",
    "Stumbler",
    "Jackpot",
    "Quick Draw",
    "Obsessed",
    "Nonstop",
    "Jack of All Trades",
];

$medals = Medals::GetAll()->content;

// same order as eclipse (grouping desc, then ordering)
usort($medals, function ($a, $b) {
    $grouping = strcmp($b['Grouping'] ?? "", $a['Grouping'] ?? "");
    if ($grouping != 0) {
        return $grouping;
    }
    return ($a['Ordering'] ?? 0) <=> ($b['Ordering'] ?? 0);
});

$alerts = Connection::execSimpleSelect("SELECT * FROM System_Alerts WHERE Start_At <= NOW() AND End_At >= NOW()");
?>
<!DOCTYPE html>
<html lang="<?= str_replace("_", "-", Translations::Locale()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="darkreader-lock">
    <title><?= e(Embed::Title()) ?></title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <?php View::EmbedTags(); ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <?php
    View::PageData("alerts", $alerts);
    View::PageData("medal-icons", Medals::IconsUrl());
    View::Asset();
    ?>
</head>
<body>
<noscript><?= tr("Sorry, Javascript is required to view this page!") ?></noscript>
<div class="content">
    <div class="retro-achiever">
        <div class="main">
            <div class="main-left">
                <div class="main-left-title">
                    <p><?= tr("Medals required for", null, "heading, the medal name Retro Achiever is shown underneath") ?></p>
                    <h1>Retro Achiever</h1>
                </div>
                <div class="main-medals-list">
                    <?php
                    foreach ($medals as $medal) {
                        if (in_array($medal['Name'], $retroMedals)) {
                            ?>
                            <a class="main-medal" href="/medals/<?= rawurlencode($medal['Name']) ?>">
                                <medal-icon src="<?= e($medal['Link']) ?>"></medal-icon>
                                <p><?= e($medal['Name']) ?></p>
                            </a>
                            <?php
                        }
                    }
                    ?>
                </div>
            </div>
            <div class="main-right">
                <img src="/img/retro_achiever/retro-achiever-panel-centered.png">
            </div>
        </div>
    </div>
    <div class="alerts" id="alerts"></div>
</div>
<script src="https://untone.org/snowflakes.js?5"></script>
</body>
</html>
