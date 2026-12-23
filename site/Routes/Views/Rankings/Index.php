<?php

use Tirian\Frontend\Embed;
use Tirian\Frontend\View;

View::Layout("Base");
View::Script("RankingsHome");

Embed::SetTitle(trText("Osekai Rankings • The best alternative ranking for osu!"));
Embed::SetDescription(trText("the best place to find alternative osu! rankings for medals, ranked maps, and more!"));
?>
<div class="page-container-inner rankings-home">
    <div>
        <div class="welcomepanel" bug="rankings/home/welcome">
            <img src="/img/branding/app/rankings.svg">
            <h2><?= tr("Welcome to", null, "app homepage, the app name is shown underneath") ?></h2>
            <h1>Osekai Rankings!</h1>
            <p><?= tr("Osekai Rankings is a place to find alternative rankings for osu! medals, ranked maps, and more!") ?></p>
        </div>

        <div class="panel" id="addpanel" bug="rankings/home/add">
            <h1><?= tr("Add A User") ?></h1>
            <div class="divider"></div>
            <p><?= tr("Add someone to Osekai - they'll take 1-5 days to show up in the rankings!") ?></p>
            <div><br></div>
            <p><?= tr("You can use this to add missing badges to Badges, or improve our data accuracy!") ?></p>
            <div class="add-form">
                <div class="input-with-text slide">
                    <p><?= tr("Username or ID") ?></p>
                    <input id="add_userid" class="input" type="text" placeholder="">
                </div>
                <button class="button" id="add_addbutton"><?= tr("Add") ?></button>
            </div>
            <warning><?= tr("Please do not spam lots of users! If you have lots of people to add, contact us!") ?></warning>
        </div>
    </div>
    <div id="rankings-home-panels" bug="rankings/home/panels">

    </div>
</div>
<div class="footer">
    <div class="center">
        <?php View::Partial("Footer"); ?>
    </div>
</div>
