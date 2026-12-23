<?php

use Tirian\Frontend\Embed;
use Tirian\Frontend\View;

View::Layout("Base");
Embed::SetTitle(trText("Page not found"));

$quotes = [
    tr("where've we gotten ourselves to?"),
    tr("uh oh, you seem to be lost!"),
    tr("oops, wrong place!"),
    tr("where've you gotten yourself to?"),
    tr("oops! that doesn't exist!"),
    tr("oh no, that page doesn't exist!"),
    tr("oopsies, this page doesn't exist >w<"),
    tr("oops, that page doesn't exist!"),
    tr("you seem to be lost!"),
    tr("where've you ended up?"),
    tr("Uh oh, looks like we hit a dead end!"),
    tr("Oh no! We couldn't find what you were looking for!"),
    tr("It appears you've stumbled upon a page that doesn't exist!"),
    tr("Oops, looks like we took a wrong turn somewhere!")
];

$subtexts = [
    tr("let's get you back on track."),
    tr("maybe somewhere below is where you want to be?"),
    tr("pick a place from our nice selection below!"),
    tr("let's get you back home... or another app, your choice:"),
    tr("let's get you back on track!"),
    tr("I'm trying my best to figure out where you are, but I just have no clue..."),
    tr("Let's not give up hope just yet. Take a look at some of our recommended pages below."),
    tr("Don't worry, we've got your back. Explore some of our popular sections below and find your way back on track."),
    tr("Let's try not to get too upset about it. Check out some of our other pages below and see if we can find what you're looking for."),
    tr("Let's get you back on the right path with some of our suggested pages below.")
];

$quote = $quotes[array_rand($quotes)];
$subtext = $subtexts[array_rand($subtexts)];
?>
<div class="center e404">
    <div class="left">
        <div class="texts">
            <p>404</p>
            <h1><?= $quote ?></h1>
            <h3><?= $subtext ?></h3>
        </div>
        <div class="buttons">
            <a href="/" class="button big"><?= tr("home") ?></a>
            <a href="/medals" class="button big"><?= tr("medals") ?></a>
            <a href="/badges" class="button big"><?= tr("badges") ?></a>
            <a href="/rankings" class="button big"><?= tr("rankings") ?></a>
            <a href="/profiles" class="button big"><?= tr("profiles") ?></a>
            <a href="/archive" class="button big"><?= tr("archive") ?></a>
        </div>
    </div>
    <div class="right">
        <img src="/img/no_results.png" alt="" tooltip="<?= tr("art by {artist}", ["artist" => "NyuPenyu"]) ?>">
    </div>
</div>
<div class="footer">
    <div class="center">
        <?php View::Partial("Footer"); ?>
    </div>
</div>
