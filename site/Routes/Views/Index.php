<?php

use App\Home\Donations;
use App\Home\Member;
use App\Home\Translators;
use Site\AppConfig;
use Tirian\Frontend\Embed;
use Tirian\Frontend\View;
use Tirian\Plugins\Translations\Languages;

View::Layout("Base");

Embed::SetTitle("Osekai");
Embed::SetDescription(trText("Osekai is a collection of apps for osu!, primarily oriented towards medal hunters and all-mode players!"));
Embed::SetBannerImage("/img/home/saros-embed.jpg");

$weblateUrl = AppConfig::Get("WEBLATE_URL");
if ($weblateUrl == "") {
    $weblateUrl = "https://weblate.untone.uk";
}

$developers = [
    new Member(10379965, "Tanza", "Project Lead"),
    new Member(2211396, "Badewanne3", "Rankings Data Engineer"),
    (new Member(1309242, "mulraf", "Lead Developer & Creator of Osekai"))->SetActive(false),
    (new Member(7197172, "jiniux", "Developer"))->SetActive(false)->SetOtherNames(["AlexS4v"]),
    (new Member(9350342, "EXtremeExploit", "Developer"))->SetActive(false)->SetOtherNames(["Pedrito"]),
    (new Member(14125695, "TheEggo", "Snapshots Developer"))->SetActive(false),
    (new Member(3357640, "Electroyan", "Rankings Data Engineer"))->SetActive(false),
];
$staff = [
    new Member(18152711, "MegaMix_Craft", ""),
    new Member(10238680, "chromb", ""),
    new Member(16487835, "ILuvSkins", "Snapshots Manager"),
    new Member(12453848, "glassive", "Community Manager"),
    (new Member(1699875, "Remyria", "Community Manager"))->SetActive(false),
];

$moderators = [
    new Member(7279762, "Coppertine", "Moderator"),
    new Member(13175102, "bentokage", "Moderator"),
    new Member(14889628, "Tomy", "Moderator"),
    new Member(13475402, "Retiu", "Moderator"),
    new Member(10792516, "Eyeonized", "Medals Moderator"),
    new Member(17465623, "yandax", "Medals Moderator"),
];

$donators = Donations::Grouped();
?>

<div class="saros-header" id="unicorn-holder">
    <div class="saros-header-scroll">
        <div><i data-lucide="chevron-down"></i></div>
        <?= tr("scroll!") ?>
    </div>
</div>
<div class="saros-header-fallback">
    <img src="/img/branding/logo_monochrome.svg" alt="Osekai">
</div>

<div class="panel-welcome">
    <div class="panel-welcome-logo"></div>
    <h1><?= tr("Welcome to Osekai!") ?></h1>
    <p><?= tr("Osekai is a collection of apps for osu!, primarily oriented towards medal hunters and all-mode players!") ?></p>
    <p><?= tr("We've been making Osekai since 2020, and continue to add new features and work closely with the community every year!") ?></p>
</div>

<div class="panel-apps" style="--hue: 200;">
    <h1><?= tr("Our Apps!") ?></h1>
    <div class="grid">
        <div style="--hue: 324;">
            <a href="/medals">
                <img src="/img/home/apps/medals.png" alt="Medals">
                <div>
                    <img src="/img/branding/app-fill/medals.svg">
                    <h2>Medals</h2>
                </div>
                <p><?= tr("Explore solutions, leave comments, and suggest beatmaps on every medal across osu!, all in one place!") ?></p>
            </a>
        </div>
        <div style="--hue: 200;">
            <a href="/rankings">
                <img src="/img/home/apps/rankings.png" alt="Rankings">
                <div>
                    <img src="/img/branding/app-fill/rankings.svg">
                    <h2>Rankings</h2>
                </div>
                <p><?= tr("Explore interactive player rankings across medals, mapping, all-mode pp, and more") ?></p>
            </a>
        </div>
        <div style="--hue: 279;">
            <a href="/badges">
                <img src="/img/home/apps/badges.png" alt="Badges">
                <div>
                    <img src="/img/branding/app-fill/badges.svg">
                    <h2>Badges</h2>
                </div>
                <p><?= tr("Check out every badge across the entirety of osu!, along with which players have them, and when they got them!") ?></p>
            </a>
        </div>
        <div style="--hue: 220;">
            <a href="/profiles">
                <img src="/img/home/apps/profiles.png" alt="Profiles">
                <div>
                    <img src="/img/branding/app-fill/profiles.svg">
                    <h2>Profiles</h2>
                </div>
                <p><?= tr("Get in-depth information about your osu! profile, map out your past in a timeline, and create future goals!") ?></p>
            </a>
        </div>
        <div style="--hue: 230;">
            <a href="/archive">
                <img src="/img/home/apps/snapshots.png" alt="Archive">
                <div>
                    <img src="/img/branding/app-fill/snapshots.svg">
                    <h2>Archive</h2>
                </div>
                <p><?= tr("Explore and download a dedicated archive of past osu! versions, from 2007 to now!") ?></p>
            </a>
        </div>
    </div>
</div>
<div class="panel-help" style="--hue: 20;">
    <div>
        <h1><?= tr("Our Past") ?></h1>
        <p><?= tr("Mulraf created Osekai all the way back in 2020 as just a leaderboard site for medals and all-mode. In 2021, with more team members on board, we released the first new app: Osekai Medals, a home for all the medal solutions.") ?></p>
        <p><?= tr('From there, after a large rewrite of the site called "Eclipse", came Osekai Profiles, and later even Snapshots and Badges!') ?></p>
        <p><?= tr('Finally, in 2024, the latest version, "Inex", began development with Tanza leading most the development and design, with it just recently in late 2026 getting all the apps ported!') ?></p>
        <p><?= tr("And that brings us to now, with you looking at our homepage! We hope you enjoy using our site, and here's to many new awesome things to come!") ?></p>
    </div>
    <div>
        <h1><?= tr("Our Future & How to help!") ?></h1>
        <p><?= tr("Osekai is entirely open-source, which means if you're any good at PHP, Javascript, or anything like that, you can hop in and help us make Osekai even awesomer!") ?></p>
        <p><?= tr("Check out our <0>Github</0> or join our Discord server where we discuss development <1>here</1>!", null, null, ['<a href="https://github.com/osekai/inex">', '<a href="https://discord.gg/zJY3W5smpU">']) ?></p>
        <h3><?= tr("Don't know how to develop?") ?></h3>
        <p><?= tr("That's fine as well! If you run into any bugs, you can use the bug reporter in the navbar to let us know, or report them on our Github <0>here</0>!", null, null, ['<a href="https://github.com/osekai/inex/issues">']) ?></p>
        <p><?= tr("If you're particularly knowledgeable about Medals, old osu! versions, or anything like that, feel free to get in touch on our Discord, we're always looking for more help running the site and keeping it going!") ?></p>
    </div>
</div>
<div class="panel-team" style="--hue: 120;">
    <div>
        <h1><?= tr("Core Osekai Team") ?></h1>
        <div>
            <h2><?= tr("Core Contributors") ?></h2>
            <?php
            foreach ($developers as $member) {
                $member->SarosPanel();
            }
            ?>
            <h2><?= tr("Staff") ?></h2>
            <?php
            foreach ($staff as $member) {
                $member->SarosPanel();
            }
            ?>
            <h2><?= tr("Moderators") ?></h2>
            <?php
            foreach ($moderators as $member) {
                $member->SarosPanel();
            }
            ?>
        </div>
    </div>
    <div>
        <h1><?= tr("Translators") ?></h1>
        <div class="translators">
            <?php
            foreach (Translators::Grouped() as $translatorsLanguageCode => $translatorsList) {
                $translatorsLanguageName = $translatorsLanguageCode;
                $translatorsLanguageFlag = null;
                if (isset(Languages::KNOWN[$translatorsLanguageCode])) {
                    [, $translatorsLanguageName, $flag] = Languages::KNOWN[$translatorsLanguageCode];
                    $translatorsLanguageFlag = "/assets/flags/4x3/" . $flag . ".svg";
                }
                ?>
                <div class="translators-language">
                    <div class="translators-language-header">
                        <?php
                        if ($translatorsLanguageFlag !== null) {
                            echo "<img src='" . $translatorsLanguageFlag . "' alt=''>";
                        }
                        ?>
                        <h2><?= e($translatorsLanguageName) ?></h2>
                    </div>
                    <div class="translators-language-list">
                        <?php
                        foreach ($translatorsList as $translatorRow) {
                            $translatorName = $translatorRow['Name'];
                            if ($translatorName === null) {
                                $translatorName = $translatorRow['Weblate_Username'];
                            }
                            ?>
                            <div class="translator-chip">
                                <a class="translator-chip-profile" href="/profiles/<?= $translatorRow['User_ID'] ?>">
                                    <img src="https://a.ppy.sh/<?= $translatorRow['User_ID'] ?>" loading="lazy">
                                    <span><?= e($translatorName) ?></span>
                                </a>
                                <a class="translator-chip-icon osu" href="https://osu.ppy.sh/u/<?= $translatorRow['User_ID'] ?>" tooltip="<?= tr("View on osu!") ?>"></a>
                                <a class="translator-chip-icon weblate" href="<?= e($weblateUrl) ?>/user/<?= rawurlencode($translatorRow['Weblate_Username']) ?>/" tooltip="<?= tr("View on Weblate") ?>"></a>
                            </div>
                            <?php
                        }
                        ?>
                    </div>
                </div>
                <?php
            }
            ?>
        </div>
        <p><?= tr("Are you a translator? Link your Weblate account in the settings popup (see navbar)! If you have over 100 strings translated you'll show up here.") ?></p>
        <p><?= tr("Want to help translate Osekai? Join our <0>Discord</0> and ask in the #translator-signup channel!", null, null, ['<a href="https://discord.gg/zJY3W5smpU">']) ?></p>

    </div>

</div>

<div class="panel-donations" style="--hue: 200;">
    <h1><?= tr("Donators") ?></h1>
    <div no-url-replace>
        <?php
        foreach ($donators as $donator) {
            // Views/Index.js turns this into the history tooltip
            $donatorHistory = [];
            foreach ($donator['Donations'] as $donation) {
                $donatorHistory[] = [
                    "Date" => $donation['Donated_At'],
                    "Amount" => round(Donations::ToGBP($donation['Amount'], $donation['Currency']), 2),
                    "Note" => $donation['Note'],
                ];
            }
            ?>
            <a class="donator-card" href="/profiles/<?= $donator['User_ID'] ?>" data-donations="<?= e(json_encode($donatorHistory)) ?>">
                <img src="https://a.ppy.sh/<?= $donator['User_ID'] ?>" loading="lazy">
                <h1><?= e($donator['Name']) ?></h1>
                <p>£<?= number_format($donator['Total'], 2) ?></p>
            </a>
            <?php
        }
        ?>
    </div>

    <p><?= tr("If you feel like financially supporting Osekai, you can support me (Tanza) personally <0>here</0>! I've been pretty much single handedly developing the site for the past 2 years, along with paying for most the infrastructure out of pocket, so anything is greatly appreciated!", null, null, ['<a href="https://ko-fi.com/tanza">']) ?></p>
    <p><?= tr("Mention your osu! username in the message and any public note you want to add (if any), and I'll give you a little heart on your profile and add you to the donators list! (might take a few days until i notice, be patient or poke me) - Please keep in mind that donating does not come with any extra features or benefits, it's just for support!") ?></p>
</div>


<div class="panel-footer" style="--hue: 200;">
    <div>
        <img src="/img/branding/app/medals.svg">
        <img src="/img/branding/app/rankings.svg">
        <img src="/img/branding/app/badges.svg">
        <img src="/img/branding/app/profiles.svg">
        <img src="/img/branding/app/snapshots.svg">
    </div>
    <small><?= tr("Made with ❤️ by the Osekai team.") ?></small>
</div>

<div class="loader">
    <?php View::Partial("Spinner"); ?>
</div>
<div class="footer">
    <div class="center">
        <?php View::Partial("Footer"); ?>
    </div>
</div>
<script src="/js/unicornStudio.umd.js"></script>
