<?php

use App\Text;
use Site\DataControllers\Comments;
use Site\DataControllers\Medals;
use Site\DataControllers\Medals\MedalBeatmaps;
use Site\DataControllers\Users;
use Tirian\Database\Connection;
use Tirian\Frontend\DiscordCard;
use Tirian\Frontend\Embed;
use Tirian\Frontend\Markdown;
use Tirian\Frontend\View;
use Tirian\Internals\ServiceStatus;
use Tirian\Permissions;
use Tirian\Routing;

// the js opens the medal, this is only for the embed
$name = Routing::$arguments["medal"] ?? null;
$medals = Medals::GetAll()->content;
$user = Users::Current();

View::Layout("Base");
View::Script("Medals");
View::PageData("medals", $medals);
View::PageData("mods", Connection::execSimpleSelect("SELECT * FROM Common_Mods"));

Embed::SetTitle("Osekai INEX / Medals");
Embed::SetDescription(trText("Explore solutions, leave comments, and suggest beatmaps on every medal across osu!, all in one place!"));
$current = null;
foreach ($medals as $medal) {
    if ($name !== null && ($medal["Name"] == $name || (string)$medal["Medal_ID"] === $name)) {
        Embed::SetTitle("Osekai Medals / " . $medal["Name"]);
        Embed::SetDescription($medal["Description"]);
        Embed::SetImage("/assets/medals/web/" . $medal["Link"]);
        $current = $medal;
    }
}

if ($current !== null && DiscordCard::Wanted()) {
    $url = "/medals/" . rawurlencode($current["Name"]);

    $text = DiscordCard::Escape($current["Description"]);
    foreach (explode("\n", Text::Plain($current["Instructions"])) as $line) {
        if ($line === "") continue;
        $text .= "\n*" . DiscordCard::Escape($line) . "*";
    }

    $card = new DiscordCard("#eb47a9");
    $card->Header(
        $current["Name"],
        $url,
        [],
        "",
        "/embed/medals/" . $current["Medal_ID"] . ".png",
        $current["Name"],
        $text
    );

    $modes = ["osu" => "osu!", "taiko" => "osu!taiko", "fruits" => "osu!catch", "catch" => "osu!catch", "mania" => "osu!mania"];
    $info = ["**" . DiscordCard::Escape($current["Grouping"]) . "**", $modes[$current["Gamemode"] ?? ""] ?? trText("Any gamemode")];
    if ($current["Supports_Stable"] == 1 && $current["Supports_Lazer"] == 1) {
        $info[] = "Stable & Lazer";
    } elseif ($current["Supports_Stable"] == 1) {
        $info[] = trText("Stable only");
    } elseif ($current["Supports_Lazer"] == 1) {
        $info[] = trText("Lazer only");
    }
    $card->Small(implode(" · ", $info));
    $card->Line();

    $card->Fold(trText("Solution"), "", function ($card) use ($current) {
        $solution = Markdown::Parse($current["Solution_Translated"] ?? $current["Solution"], false);
        foreach (Text::DiscordBlocks($solution) as $block) {
            $card->LongText($block);
        }
        if ($current["Mods"] !== null) {
            $card->LongText("### " . trText("Mods") . "\n`" . str_replace(",", "` `", $current["Mods"]) . "`");
        }
        if (preg_match('#<img[^>]+src="(https://[^"]+\.(?:gif|png|jpe?g|webp))"#i', $solution, $image)) {
            $card->Gallery([["url" => html_entity_decode($image[1])]]);
        }
    });

    $links = [];
    foreach (MedalBeatmaps::GetFor($current["Medal_ID"])->content as $beatmap) {
        if ($beatmap["Song_Title"] === null) continue;
        $votes = "";
        if ($beatmap["VoteCount"] > 0) {
            $votes = "(+" . $beatmap["VoteCount"] . ")";
        }
        $links[] = [
            "text" => $beatmap["Song_Title"] . " [" . $beatmap["Difficulty_Name"] . "]",
            "url" => "https://osu.ppy.sh/b/" . $beatmap["Beatmap_ID"],
            "after" => $votes,
        ];
    }
    $card->Fold(trText("Beatmaps"), trText("{count, plural, one {# beatmap} other {# beatmaps}}", ["count" => count($links)]), function ($card) use ($links) {
        $card->LinkList(array_slice($links, 0, 10));
    });

    $comments = Comments::ForCard($current["Medal_ID"], "Medals_Data");
    $card->Fold(trText("Top Comments"), "", function ($card) use ($comments) {
        foreach ($comments as $comment) {
            $card->LongText($comment);
        }
    });

    $heldBy = "";
    if ($current["Frequency"] !== null) {
        $heldBy = trText("Held by {percentage}% of users", ["percentage" => (string)round($current["Frequency"] * 100, 4)]);
    }
    $card->Fold(trText("Adoption"), $heldBy, function ($card) use ($current) {
        $card->Text("### " . trText("{count, plural, one {# user} other {# users}}", ["count" => (int)$current["Count_Achieved_By"]]));
        // a picture that doesn't load can break the whole embed
        if (ServiceStatus::Get("Imagepier")["alive"] && count(Medals::Adoption($current["Medal_ID"])) > 1) {
            $card->Gallery([["url" => "/medals/" . $current["Medal_ID"] . "/graph.png"]]);
        }
    });

    $buttons = [trText("View medal") => $url];
    if (preg_match('/^[\w-]{11}$/', $current["Video_URL"] ?? "")) {
        $buttons[trText("Watch video")] = "https://www.youtube.com/watch?v=" . $current["Video_URL"];
    }
    $card->Buttons($buttons);

    $dates = [];
    if ($current["Date_Released"] !== null) {
        // midnight would be the day before west of the uk
        $released = strtotime(substr($current["Date_Released"], 0, 10) . " 12:00 UTC");
        $dates[] = trText("Released {date}", ["date" => DiscordCard::Date($released)]);
    }
    if ($current["First_Achieved_Username"] !== null && $current["First_Achieved_Date"] !== null) {
        $dates[] = trText("First achieved by {user} on {date}", [
            "user" => DiscordCard::Link($current["First_Achieved_Username"], "/profiles/" . $current["First_Achieved_User_ID"]),
            "date" => DiscordCard::Date(strtotime($current["First_Achieved_Date"] . " UTC")),
        ]);
    }
    if (count($dates) > 0) {
        $card->Small(implode(" · ", $dates));
    }
    Embed::SetDiscordCard($card);
}

if ($current === null && DiscordCard::Wanted()) {
    $beatmapCount = Connection::execSimpleSelect("SELECT COUNT(*) AS Count FROM Medals_Beatmaps WHERE Deleted = 0")[0]["Count"];

    $card = new DiscordCard("#eb47a9");
    $card->Header("Osekai Medals", "/medals", [], "", null, "", DiscordCard::Escape(Embed::$description));
    $card->Gallery([["url" => "/img/home/apps/medals.png"]]);
    $card->Small(implode(" · ", [
        "**" . trText("{count, plural, one {# medal} other {# medals}}", ["count" => count($medals)]) . "**",
        trText("{count, plural, one {# beatmap} other {# beatmaps}}", ["count" => (int)$beatmapCount]),
    ]));
    $card->Line();

    $popular = [];
    foreach (Medals::Popular(30, 5) as $medal) {
        $popular[] = ["text" => $medal["Name"], "url" => "/medals/" . $medal["Medal_ID"]];
    }
    if (count($popular) > 0) {
        $card->LongText("### " . trText("Popular This Month"));
        $card->LinkList($popular);
        $card->Line();
    }

    $new = [];
    foreach ($medals as $medal) {
        if (strtotime((string)$medal["Date_Released"]) >= strtotime("-1 month")) {
            $new[] = ["text" => $medal["Name"], "url" => "/medals/" . $medal["Medal_ID"]];
        }
    }
    $card->Fold(trText("New Medals"), trText("{count, plural, one {# medal} other {# medals}}", ["count" => count($new)]), function ($card) use ($new) {
        $card->LinkList(array_slice($new, 0, 10));
    });

    $discussed = [];
    foreach (Medals::MostDiscussed(30, 5) as $medal) {
        $discussed[] = ["text" => $medal["Name"], "url" => "/medals/" . $medal["Medal_ID"], "after" => "(" . trText("{count, plural, one {# comment} other {# comments}}", ["count" => (int)$medal["Count"]]) . ")"];
    }
    $card->Fold(trText("Most Discussed"), trText("This month"), function ($card) use ($discussed) {
        $card->LinkList($discussed);
    });

    $rarest = $medals;
    usort($rarest, function ($a, $b) {
        return $a["Count_Achieved_By"] <=> $b["Count_Achieved_By"];
    });
    $links = [];
    foreach (array_slice($rarest, 0, 5) as $medal) {
        $links[] = ["text" => $medal["Name"], "url" => "/medals/" . $medal["Medal_ID"], "after" => "(" . round($medal["Frequency"] * 100, 4) . "%)"];
    }
    $card->Fold(trText("Rarest Medals"), "", function ($card) use ($links) {
        $card->LinkList($links);
    });

    $card->Buttons([trText("Browse medals") => "/medals"]);
    Embed::SetDiscordCard($card);
}
?>
<div class="medals__loader">
    <?php View::Partial("Spinner"); ?>
</div>
<div class="medals__page home" id="medal-page">
    <div class="sidebar">
        <div class="sidebar-md-toolbar">
            <div class="input-container">
                <i data-lucide="search"></i>
                <input type="text" class="input" placeholder="<?= tr("search") ?>" id="medal_search" bug="medals/search">
                <button class="hidden" id="medal_search_clear"><i data-lucide="x"></i></button>
            </div>
            <?php
            if ($user !== null) {
                ?>
                <button class="button square" tooltip="<?= tr("Filter") ?>" id="filter-button" bug="medals/search_filter">
                    <i data-lucide="filter"></i>
                </button>
            <?php } else { ?>
                <a tooltip="<?= tr("Log in to use Filter") ?>" href="/login">
                    <button class="button square disabled" tooltip="<?= tr("Log in to use this feature") ?>" id="filter-button">
                        <i data-lucide="filter"></i>
                    </button>
                </a>
            <?php } ?>
        </div>

        <div id="no-results" class="sidebar__no-results hidden">
            <img src="/img/no_results.png">
            <h1><?= tr("Can't find that medal!") ?></h1>
        </div>
        <div id="sidebar">

        </div>
    </div>
    <div class="main col-reset" id="main-col">
        <div class="main-inner">
            <div class="bg-outer">
                <div class="bg"></div>
            </div>
            <div class="homepage" id="medal-home">
                <div class="hp-navbar">
                    <img src="/img/branding/app-fill/medals.svg">
                    <h1><?php
                        if ($user !== null) {
                            echo tr("Welcome back to Osekai Medals, {name}!", ["name" => $user["username"]]);
                        } else {
                            echo tr("Welcome back to Osekai Medals!");
                        }
                        ?>
                    </h1>
                </div>
                <?php
                $new = [];
                $oneMonthAgo = strtotime("-1 month");
                foreach ($medals as $medal) {
                    if (strtotime((string)$medal["Date_Released"]) >= $oneMonthAgo) {
                        $new[] = $medal;
                    }
                }
                if ($new !== []) {
                    ?>
                    <div class="homepage-panel" bug="medals/home/new">
                        <h1><?= tr("New Medals are here!") ?></h1>
                        <div class="medals-grid">
                            <?php
                            foreach ($new as $medal) {
                                ?>
                                <a class="medal-card" medal-button="<?= $medal["Medal_ID"] ?>">
                                    <img src="/assets/medals/web/<?= e($medal["Link"]) ?>">
                                    <h1><?= e($medal["Name"]) ?></h1>
                                    <h2><?= e($medal["Description"]) ?></h2>
                                </a>
                            <?php } ?>
                        </div>
                    </div>
                    <?php
                }
                ?>
                <div class="homepage-panel" bug="medals/home/suggestions">
                    <h1><?= tr("Our recommendations for you") ?></h1>
                    <div class="recommendations-grid" id="recommendations-grid">
                        <?php
                        for ($x = 0; $x < 10; $x++) {
                            ?>
                            <div class="medal-suggestion placeholder"></div>
                        <?php
                        }
                        ?>
                        <div class="recommendation-loader-overlay">
                            <?php View::Partial("Spinner"); ?>
                            <div id="loader-funny-text">

                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="scrollable _hidden" id="medal-info">
                <div class="mobile medal__info-toolbar">
                    <button id="back" class="button pill-button"><i data-lucide="chevron-left"></i> <?= tr("Back") ?></button>
                </div>
                <div class="main-left">
                    <div class="panel medal__info">
                        <div class="medal__info-upper" bug="medals/info/info">
                            <medal-icon id="medal_image" fancy="true" src="all-secret-jackpot"></medal-icon>
                            <div class="medal__info-text">
                                <div>
                                    <h1>
                                        <div id="medal_obtained">
                                            <i data-lucide="check"></i>
                                        </div>
                                        <span id="medal_name"></span>
                                    </h1>
                                    <h2 id="medal_description"></h2>
                                    <h3 id="medal_instructions"></h3>
                                </div>
                                <?php
                                if (Permissions::Has("medal.edit")) {
                                    ?>
                                    <div class="button pill-button pill-button-square" id="medal-edit-button" tooltip="Edit Medal">
                                        <i data-lucide="pencil"></i>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>
                        <div class="medal__info-solution" bug="medals/info/solution">
                            <h1><?= tr("Solution") ?></h1>
                            <p id="medal_solution"><?= tr("Solution") ?></p>
                            <div class="md-toolbar">
                                <div id="mods"></div>
                                <div id="support">
                                    <div class="support-pill" id="support-stable">
                                        <div icon></div>
                                        <p>Stable</p>
                                    </div>
                                    <div class="support-pill" id="support-lazer">
                                        <div icon></div>
                                        <p>Lazer</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="panel" id="medal_beatmaps_panel" bug="medals/info/beatmaps">
                        <div class="panel-header">
                            <h1><?= tr("Beatmaps") ?></h1>
                            <button id="medal_beatmaps_add" class="button cta pill-button"><?= tr("Add Beatmap") ?></button>
                        </div>
                        <div class="divider"></div>
                        <div id="medal_beatmaps">

                        </div>
                    </div>
                </div>
                <div class="main-right">
                    <div class="panel hidden" id="medal_video_panel" bug="medals/info/video">
                        <div class="panel-header">
                            <h1><?= tr("Video") ?></h1>
                        </div>
                        <div class="divider"></div>
                        <div class="medal__video" id="medal_video"></div>
                    </div>
                    <div class="panel">
                        <div class="loader-overlay" id="extra-loader">
                            <?php View::Partial("Spinner"); ?>
                        </div>
                        <div class="panel-header">
                            <h1><?= tr("Extra Info") ?></h1>
                        </div>
                        <div class="divider"></div>
                        <div class="medal__extra-info col-reset">
                            <div bug="medals/info/stats/release" extra-info-panel="release">
                                <div class="header">
                                    <h3><?= tr("Release Date") ?></h3>
                                    <button selector="collapse">
                                        <i data-lucide="chevron-down"></i>
                                    </button>
                                </div>
                                <div class="inner">
                                    <h1 id="medal_release_date"></h1>
                                    <h2 id="medal_release_date_ago"></h2>
                                </div>
                            </div>
                            <div class="fab" bug="medals/info/stats/first_achieved" extra-info-panel="first">
                                <div class="header">
                                    <h3><?= tr("First Achieved By") ?></h3>
                                    <button selector="collapse">
                                        <i data-lucide="chevron-down"></i>
                                    </button>
                                </div>
                                <a target="_blank" id="medal_first_achieved_by_link" class="inner">
                                    <img id="medal_first_achieved_by_pfp">
                                    <h1 id="medal_first_achieved_by"></h1>
                                    <h2 id="medal_first_achieved_date"></h2>
                                </a>
                            </div>
                            <div bug="medals/info/stats/adoption" extra-info-panel="adoption">
                                <div class="header">
                                    <h3><?= tr("Medal Adoption") ?></h3>
                                    <p id="medal_adoption_text"><span id="medal_adoption_users"></span></p>
                                    <button selector="collapse">
                                        <i data-lucide="chevron-down"></i>
                                    </button>
                                </div>
                                <div class="inner" id="medal_adoption_graph">

                                </div>
                            </div>
                            <div bug="medals/info/stats/users" extra-info-panel="users" class="collapsed">
                                <div class="header">
                                    <h3><?= tr("Medal Owners") ?></h3>
                                    <button selector="collapse">
                                        <i data-lucide="chevron-down"></i>
                                    </button>
                                </div>
                                <div class="inner extrainfo-playerlist">
                                    <div class="info">
                                        <p id="medal_users_text">
                                            <span id="medal_users_real_total"></span>
                                            <span id="medal_users_osu_total"></span>
                                        </p>
                                        <div tooltip="<?= tr("Osekai can only track the data of so many users without processing times going through the roof. Beacuse of this, we can't always show every user which has a medal.") ?>">

                                            <i data-lucide="info"></i>
                                        </div>
                                    </div>
                                    <div class="list" id="medal_users_list">

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="panel">
                        <div class="panel-header">
                            <h1><?= tr("Comments") ?></h1>
                            <div class="left sort-toggle" id="comments_dropdown"><?= tr("loading") ?></div>
                        </div>
                        <div class="divider"></div>
                        <comments-section sort-button="comments_dropdown" section="Medals_Data" ref="0"
                                          id="comments"></comments-section>
                    </div>
                </div>
            </div>
        </div>
        <div class="main-footer">
            <?php View::Partial("Footer"); ?>
        </div>
    </div>
</div>

<div class="medals__unsaved hidden" id="unsaved-medals"></div>
