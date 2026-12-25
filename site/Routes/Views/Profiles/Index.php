<?php

use Site\DataControllers\Users;
use Tirian\Frontend\Embed;
use Tirian\Frontend\View;
use Tirian\Plugins\Session\Session;

View::Layout("Base");
View::Script("ProfilesHome");

Embed::SetTitle("Osekai Profiles");
Embed::SetDescription(trText("Check out Osekai Profiles! Featuring stats, medals, goals, timeline, and more, for every single osu! user!"));
Embed::AddTags("profiles,user_profile,badges,graph,chart,goals");
?>

<div class="page-container-inner profiles-home" no-url-replace>
    <div class="profiles-home-side">
        <div class="welcomepanel">
            <img src="/img/branding/app/profiles.svg">
            <h2><?= tr("Welcome to", null, "app homepage, the app name is shown underneath") ?></h2>
            <h1>Osekai Profiles!</h1>
            <p><?= tr("An in-depth look at your osu! profile, with medals, timeline, goals, and more - now on INEX!") ?></p>
        </div>

        <?php
        if (Session::LoggedIn()) {
            $you = Users::Current();
            ?>
            <a href="/profiles/<?= intval($you['id']) ?>" class="your-profile">
                <img src="https://a.ppy.sh/<?= intval($you['id']) ?>">
                <div class="texts">
                    <p><?= tr("Your Profile") ?></p>
                    <h1><?= htmlspecialchars($you['username']) ?></h1>
                </div>
            </a>
            <?php
        } else {
            ?>
            <a href="/login" class="your-profile">
                <div class="texts">
                    <p><?= tr("Not logged in") ?></p>
                    <h1><?= tr("Log in to view & edit your profile") ?></h1>
                </div>
            </a>
            <?php
        }
        ?>

        <div class="panel panel-search">
            <h1><?= tr("Find a Profile") ?></h1>
            <div class="divider"></div>
            <div class="profile-search">
                <input class="input" type="text" name="username" placeholder="<?= tr("Search for a user...") ?>"
                       pr-el="search-input">
                <div class="profile-search-results hidden" pr-el="search-results"></div>
            </div>
        </div>

        <div class="panel">
            <h1><i data-lucide="eye"></i> <?= tr("Most Viewed") ?></h1>
            <div class="divider"></div>
            <div class="profile-list" pr-el="most-viewed"></div>
        </div>
        <?php if (Session::LoggedIn()) { ?>
            <div class="panel">
                <h1><i data-lucide="history"></i> <?= tr("Recently Viewed") ?></h1>
                <div class="divider"></div>
                <div class="profile-list" pr-el="recently-viewed"></div>
            </div>
        <?php } ?>
    </div>
    <div class="profiles-home-main">
        <div class="panel panel-leaderboard">
            <div class="panel-header">
                <h1><i data-lucide="chart-line"></i> <?= tr("Leaderboard") ?></h1>
                <gamemode-selector value="osu" allow-all pr-el="leaderboard-mode"></gamemode-selector>
            </div>
            <div class="divider"></div>
            <div class="leaderboard-tabs">
                <button class="pill-button active" pr-el="leaderboard-tab" leaderboard-type="pp"><?= tr("Performance") ?></button>
                <button class="pill-button" pr-el="leaderboard-tab" leaderboard-type="medals"><?= tr("Medals") ?></button>
            </div>
            <div class="profile-list leaderboard" pr-el="leaderboard"></div>
        </div>
    </div>
</div>

<?php
View::Partial("Footer");
?>
