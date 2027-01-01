<?php

use Site\DataControllers\Badges;
use Site\DataControllers\Rankings;
use Tirian\Frontend\DiscordCard;
use Tirian\Frontend\Embed;
use Tirian\Frontend\View;
use Tirian\Routing;

View::Layout("Base");
View::Script("Badges");

// the js opens the badge, this is only for the embed
$badge = null;
if (isset(Routing::$arguments["badge"])) {
    $response = Badges::Get(Routing::$arguments["badge"]);
    if ($response->success) {
        $badge = $response->content;
    }
}

if ($badge === null) {
    Embed::SetTitle("Osekai Badges");
    Embed::SetDescription(trText("Check out every badge across the entirety of osu!, along with which players have them, and when they got them!"));

    if (DiscordCard::Wanted()) {
        $badges = Badges::GetAll()->content;
        $players = [];
        foreach ($badges as $row) {
            foreach ($row["Users"] as $badgeUser) {
                $players[$badgeUser["User_ID"]] = true;
            }
        }

        $card = new DiscordCard("#b147eb");
        $card->Header("Osekai Badges", "/badges", [], "", null, "", DiscordCard::Escape(Embed::$description));
        $card->Gallery([["url" => "/img/home/apps/badges.png"]]);
        $card->Small(implode(" · ", [
            "**" . trText("{count, plural, one {# badge} other {# badges}}", ["count" => count($badges)]) . "**",
            trText("{count, plural, one {# player} other {# players}}", ["count" => count($players)]),
        ]));
        $card->Line();

        $links = [];
        foreach (array_slice($badges, 0, 5) as $row) {
            $links[] = [
                "text" => $row["Description"] ?? $row["RealName"],
                "url" => "/badges/" . rawurlencode($row["Name"]),
                "after" => "(" . trText("{count, plural, one {# player} other {# players}}", ["count" => count($row["Users"])]) . ")",
            ];
        }
        $card->LongText("### " . trText("Newest Badges"));
        $card->LinkList($links);
        $card->Line();

        $links = [];
        foreach (array_slice(Rankings::Top("badges"), 0, 5) as $row) {
            $links[] = [
                "text" => $row["Name"],
                "url" => "/profiles/" . $row["ID"],
                "after" => "(" . trText("{count, plural, one {# badge} other {# badges}}", ["count" => (int)$row["Count_Badges"]]) . ")",
            ];
        }
        $card->Fold(trText("Most Badges"), "", function ($card) use ($links) {
            $card->LinkList($links);
        });

        $card->Buttons([trText("Browse badges") => "/badges"]);
        Embed::SetDiscordCard($card);
    }
} else {
    $userCount = count($badge["Users"]);
    $date = date("F j, Y", strtotime((string)$badge["First_Date_Awarded"]));

    $previewNames = array_slice(array_column($badge["Users"], "Username"), 0, 3);
    $previewStr = implode(", ", $previewNames);
    if ($userCount > 3) {
        $previewStr .= trText(", +{count} more", ["count" => $userCount - 3]);
    }

    Embed::SetTitle("Osekai Badges / " . $badge["Description"]);
    Embed::SetDescription(
        trText("First awarded {date}", ["date" => $date]) . "\n" .
        trText("{count, plural, one {# player} other {# players}}: {users}", ["count" => $userCount, "users" => $previewStr])
    );
    Embed::SetBannerImage($badge["Image_URL"]);

    if (DiscordCard::Wanted()) {
        $url = "/badges/" . rawurlencode($badge["Name"]);

        $card = new DiscordCard("#b147eb");
        $card->Header($badge["Description"], $url);
        $card->Gallery([["url" => "/embed/badges/" . rawurlencode($badge["Name"]) . ".png"]]);
        $card->Small(implode(" · ", [
            "**" . trText("{count, plural, one {# player} other {# players}}", ["count" => $userCount]) . "**",
            trText("First awarded {date}", ["date" => DiscordCard::Date(strtotime($badge["First_Date_Awarded"] . " UTC"))]),
        ]));
        $card->Line();

        $links = [];
        foreach ($badge["Users"] as $badgeUser) {
            if ($badgeUser["Username"] === null) continue;
            $links[] = ["text" => $badgeUser["Username"], "url" => "/profiles/" . $badgeUser["User_ID"]];
        }
        $card->Fold(trText("Users"), $previewStr, function ($card) use ($links) {
            $card->LinkList(array_slice($links, 0, 15));
        });

        $card->Buttons([trText("View badge") => $url]);
        Embed::SetDiscordCard($card);
    }
}
?>
<div class="badges__outer">
    <div class="list__area">
        <div class="list__bar-outer">
            <div class="list__bar">
                <div bug="badges/filtering">
                    <searchable-dropdown id="sort-dropdown" searchable="false"></searchable-dropdown>
                    <button id="ascend-button" class="button square">

                    </button>
                </div>
                <div class="input-icon-container">
                    <i data-lucide="search"></i>
                    <input type="text" class="input" placeholder="<?= tr("Search Badges") ?>" id="badge_search" bug="badges/searchbar">
                </div>
                <div id="display_toggle" class="badges__display-toggles" bug="badges/display-toggles">

                </div>
            </div>
        </div>
        <div id="spacer" class="">
            <div id="grid-loader"><?php View::Partial("Spinner"); ?></div>
            <div id="grid" class="padding badges__grid" bug="badges/grid"></div>
        </div>
    </div>
    <div class="badges__sidebar-close-area" id="close-sidebar-2"></div>
    <div class="badges__sidebar" id="badge-sidebar">
        <div class="badges__sidebar-inner">
            <div class="badges__sidebar_toolbar">
                <button class="button icon-button" id="close-sidebar">
                    <i data-lucide="chevron-right"></i>
                    <?= tr("Close") ?>
                </button>
            </div>
            <div class="padding info">
                <div class="top" bug="badges/info">
                    <img src="" id="badge-img">
                    <div class="size-1x">
                        <img src="" id="badge-img-1x">
                        <p>1x</p>
                    </div>
                </div>
                <div class="floater" bug="badges/data">
                    <code id="badge-name-real">name-name</code>
                    <h1 id="badge-description">Name</h1>
                </div>
                <div bug="badges/extradata">
                    <h2 id="badge-users-text"><strong id="badge-users"></strong></h2>
                    <h3><?= tr("first achieved <0>2 years ago</0>", null, null, ['<strong id="badge-achieved">']) ?></h3>
                </div>
            </div>
            <div class="divider"></div>
            <div class="padding">
                <h1><?= tr("Users") ?></h1>
                <div id="badge-users-list" class="users-list" bug="badges/users-list">

                </div>
            </div>
        </div>
    </div>
</div>
