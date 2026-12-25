<?php

use Site\DataControllers\Medals;
use Site\DataControllers\Users;
use Site\AppConfig;
use Tirian\Database\Connection;
use Tirian\Frontend\Embed;
use Tirian\Frontend\View;
use Tirian\Plugins\Roles\Roles;
use Tirian\Plugins\Translations\Translations;

Embed::SetSiteName("Osekai");
Embed::AddTags("achievements,osekai,solutions,tips,osu,medals,solution,osu!,osugame,game");

$user = Users::Current();
if ($user !== null) {
    $user["roles"] = Roles::For($user["id"]);
}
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
    View::PageData("user", $user);
    View::PageData("alerts", $alerts);
    View::PageData("medal-icons", Medals::IconsUrl());
    View::PageData("scripts-api-url", AppConfig::Get("SCRIPTS_API_URL"));
    View::Asset();
    ?>
</head>
<body>
<noscript><?= tr("Sorry, Javascript is required to view this page!") ?></noscript>
<template id="spinner"><?php View::Partial("Spinner"); ?></template>
<div class="content">
    <?php View::Partial("Navbar"); ?>
    <div class="page-container" id="main">
        <?= View::$currentContent ?>
    </div>
    <div class="alerts" id="alerts"></div>
</div>
<script src="https://untone.org/snowflakes.js?5"></script>
</body>
</html>
