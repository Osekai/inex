<?php

use Site\DataControllers\Profiles\Leaderboard;
use Site\DataControllers\Profiles\Visits;
use Site\DataControllers\Users;
use Tirian\Frontend\DiscordCard;
use Tirian\Frontend\Embed;
use Tirian\Frontend\View;
use Tirian\Plugins\Session\Session;

View::Layout("Base");
View::Script("ProfilesHome");

Embed::SetTitle("Osekai Profiles");
Embed::SetDescription(trText("Get in-depth information about your osu! profile, map out your past in a timeline, and create future goals!"));
Embed::AddTags("profiles,user_profile,badges,graph,chart,goals");

if (DiscordCard::Wanted()) {
    $card = new DiscordCard("#4789eb");
    $card->Header("Osekai Profiles", "/profiles", [], "", null, "", DiscordCard::Escape(Embed::$description));
    $card->Gallery([["url" => "/img/home/apps/profiles.png"]]);
    $card->Line();

    $links = [];
    foreach (Visits::MostVisited(10, 14)->content as $row) {
        if ($row["Name"] === null) continue;
        $links[] = ["text" => $row["Name"], "url" => "/profiles/" . $row["User_ID"], "after" => "(" . trText("{count, plural, one {# view} other {# views}}", ["count" => (int)$row["Visits"]]) . ")"];
    }
    if (count($links) > 0) {
        $card->LongText("### " . trText("Most Viewed"));
        $card->LinkList(array_slice($links, 0, 5));
        $card->Line();
    }

    $top = function ($rows, $after = "") {
        $lines = [];
        foreach (array_slice($rows, 0, 5) as $row) {
            $lines[] = $row["Rank"] . ". " . DiscordCard::Link($row["Name"], "/profiles/" . $row["ID"]) . " · **" . number_format((float)$row["Value"]) . $after . "**";
        }
        return implode("\n", $lines);
    };
    $card->Fold(trText("Performance"), "All-Mode", function ($card) use ($top) {
        $card->LongText($top(Leaderboard::Get("")->content, "spp"));
    });
    $card->Fold(trText("Medals"), "", function ($card) use ($top) {
        $card->LongText($top(Leaderboard::Get("", "medals")->content));
    });

    $card->Buttons([trText("Find a profile") => "/profiles"]);
    Embed::SetDiscordCard($card);
}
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
