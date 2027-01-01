<?php

use App\Text;
use Site\DataControllers\Comments;
use Site\DataControllers\Profiles;
use Site\DataControllers\Profiles\Goals;
use Tirian\Frontend\DiscordCard;
use Tirian\Frontend\Embed;
use Tirian\Frontend\View;
use Tirian\Plugins\Roles\Roles;
use Tirian\Routing;

$args = [Routing::$arguments["user"], Routing::$arguments["gamemode"] ?? ""];

// same request the api would do, the js reads it from the page data
$profileResponse = Profiles::Get($args[0], $args[1]);
if ($profileResponse->success) {
    $embedUser = $profileResponse->content['User'];

    // username in the url, send them to the id version
    if ((string)$embedUser['id'] !== (string)$args[0]) {
        $redirectUrl = "/profiles/" . intval($embedUser['id']);
        if (!empty($args[1])) {
            $redirectUrl .= "/" . rawurlencode($args[1]);
        }
        View::Redirect($redirectUrl);
    }
    Embed::SetTitle("Osekai Profiles • " . $embedUser['username']);
    Embed::SetDescription(trText("Check out the Osekai Profiles page for {username}! Including stats, medals, goals, timeline, and more!", ["username" => $embedUser['username']]));
    Embed::SetImage("https://a.ppy.sh/" . intval($embedUser['id']));
    Embed::AddTags($embedUser['username'] . ",profiles,user_profile");

    if (DiscordCard::Wanted()) {
        $profile = $profileResponse->content;
        $url = "/profiles/" . intval($embedUser['id']);
        if (!empty($args[1])) {
            $url .= "/" . rawurlencode($args[1]);
        }

        // same as CLUBS in Utils/Clubs.js
        $clubs = [100 => "#f72585", 98 => "#FAD82E", 95 => "#FF445A", 90 => "#E44AFF", 80 => "#65C4FF", 60 => "#5AFFC3", 40 => "#9FB5D8"];
        $medalStats = $profile['Statistics']['Medals'];
        $clubName = "";
        $club = null;
        $nextClub = null;
        $colour = "#4789eb";
        foreach ($clubs as $clubRank => $clubColour) {
            if ($medalStats['Percentage'] >= $clubRank) {
                $clubName = $clubRank . "% Club";
                $club = $clubRank;
                $colour = $clubColour;
                break;
            }
            $nextClub = $clubRank;
        }

        $info = [];
        if (!empty($embedUser['country']['name'])) {
            $info[] = "**" . DiscordCard::Escape($embedUser['country']['name']) . "**";
        }
        if (!empty($embedUser['statistics']['global_rank'])) {
            $modes = ["osu" => "osu!", "taiko" => "osu!taiko", "fruits" => "osu!catch", "mania" => "osu!mania"];
            $info[] = trText("#{rank} Global", ["rank" => number_format($embedUser['statistics']['global_rank'])]) . " (" . ($modes[$embedUser['Statistics_Mode']] ?? $modes[$embedUser['playmode']]) . ")";
        }

        $card = new DiscordCard($colour);
        $card->Header(
            $embedUser['username'],
            $url,
            [],
            "",
            "https://a.ppy.sh/" . intval($embedUser['id']),
            trText("{name}'s profile picture", ["name" => $embedUser['username']]),
            DiscordCard::Escape(Text::Plain($profile['Bio_Html'], 200))
        );
        // the default ones are boring
        if (!empty($embedUser['cover']['custom_url'])) {
            $card->Gallery([["url" => $embedUser['cover']['custom_url']]]);
        }
        if (count($info) > 0) {
            $card->Small(implode(" · ", $info));
        }
        $card->Line();

        $medalText = trText("{count, plural, one {# medal} other {# medals}} ({percentage}%)", [
            "count" => $medalStats['TotalAchieved'],
            "percentage" => (string)$medalStats['Percentage'],
        ]);
        if ($clubName !== "") {
            $medalText .= " · " . $clubName;
        }
        $favourite = null;
        $rarest = [];
        foreach ($profile['Medals'] as $medal) {
            if ($medal['Medal_ID'] == $profile['Favourite_Medal']) {
                $favourite = $medal;
            }
            // same as PackGroupings in Utils/Misc.js
            if ($medal['Obtained'] && !in_array($medal['Grouping'], ["Beatmap Packs", "Beatmap Spotlights", "Beatmap Challenge Packs"])) {
                $rarest[] = $medal;
            }
        }
        usort($rarest, function ($a, $b) {
            return $a['Count_Achieved_By'] <=> $b['Count_Achieved_By'];
        });
        $links = [];
        foreach (array_slice($rarest, 0, 5) as $medal) {
            $links[] = [
                "text" => $medal['Name'],
                "url" => "/medals/" . $medal['Medal_ID'],
                "after" => "(" . round($medal['Frequency'] * 100, 4) . "%)",
            ];
        }

        // same as RANK_CUTOFF in Views/Profile.js
        $rankText = function ($ranks) use ($profile) {
            if (!$profile['InRankingState'] || $ranks['Global'] === null || $ranks['Global'] > 10000) {
                return "";
            }
            return trText("#{global} Global, #{country} Country", [
                "global" => number_format($ranks['Global']),
                "country" => number_format($ranks['Country']),
            ]);
        };

        $card->Fold(trText("Medals"), $medalText, function ($card) use ($medalStats, $favourite, $links, $rankText, $club, $clubName, $nextClub) {
            $rank = $rankText($medalStats['Ranks']);
            if ($club !== null) {
                $text = "# " . $clubName;
                if ($rank !== "") {
                    $text .= "\n## " . $rank;
                }
                if ($nextClub !== null) {
                    $text .= "\n### " . trText("{count, plural, one {# medal} other {# medals}} until {club}", [
                        "count" => (int)ceil($medalStats['TotalReleased'] * $nextClub / 100) - $medalStats['TotalAchieved'],
                        "club" => $nextClub . "% Club",
                    ]);
                }
                $card->Section($text, "/embed/clubs/" . $club . ".png");
            } elseif ($rank !== "") {
                $card->LongText("### " . $rank);
            }
            if (($club !== null || $rank !== "") && ($favourite !== null || count($links) > 0)) {
                $card->Line();
            }
            if ($favourite !== null) {
                $card->LongText("### " . trText("Favourite Medal") . "\n" . DiscordCard::Link($favourite['Name'], "/medals/" . $favourite['Medal_ID']));
            }
            if (count($links) > 0) {
                $card->LongText("### " . trText("Rarest Medals"));
                $card->LinkList($links);
            }
        });

        $allMode = $profile['Statistics']['AllMode'];
        $stdevRank = $rankText($allMode['Stdev']);
        $totalRank = $rankText($allMode['Total']);
        $card->Fold("All-Mode", $stdevRank, function ($card) use ($allMode, $stdevRank, $totalRank) {
            if ($stdevRank !== "") {
                $card->LongText("### " . trText("Standard Deviation") . "\n" . $stdevRank . " · **" . number_format((float)$allMode['Stdev']['PP']) . "spp**");
            }
            if ($totalRank !== "") {
                $card->LongText("### " . trText("Total") . "\n" . $totalRank . " · **" . number_format((float)$allMode['Total']['PP']) . "pp**");
            }
        });

        $goals = [];
        foreach ($profile['Goals']->content as $goal) {
            if ($goal['Claimed'] === null && $goal['Progress'] !== null) {
                $goals[] = $goal;
            }
        }
        usort($goals, function ($a, $b) {
            return $b['Progress'] <=> $a['Progress'];
        });
        $goalTypes = Goals::Types();
        $lines = [];
        foreach (array_slice($goals, 0, 5) as $goal) {
            $goalName = $goalTypes[$goal['Type']]['Name'];
            if ($goal['Gamemode'] !== null) {
                $goalName .= " (" . $goal['Gamemode'] . ")";
            }
            $lines[] = "- **" . DiscordCard::Escape($goalName) . "** " . number_format((float)$goal['Value']) . " · " . floor($goal['Progress'] * 100) . "%";
        }
        $card->Fold(trText("Goals"), trText("{count, plural, one {# in progress} other {# in progress}}", ["count" => count($goals)]), function ($card) use ($lines) {
            $card->LongText(implode("\n", $lines));
        });

        $points = array_reverse($profile['Timeline']->content);
        $card->Fold(trText("Timeline"), trText("{count, plural, one {# point} other {# points}}", ["count" => count($points)]), function ($card) use ($points) {
            foreach (array_slice($points, 0, 5) as $point) {
                // midnight would be the day before west of the uk
                $date = DiscordCard::Date(strtotime($point['Date'] . " 12:00 UTC"));
                $note = preg_replace('/\s+/u', " ", $point['Note']);
                $card->LongText("**" . $date . "**\n> " . DiscordCard::Escape(mb_strimwidth($note, 0, 200, "…")));
            }
        });

        $comments = Comments::ForCard($embedUser['id'], "Profiles_Data");
        $card->Fold(trText("Top Comments"), "", function ($card) use ($comments) {
            foreach ($comments as $comment) {
                $card->LongText($comment);
            }
        });

        $card->Buttons([
            trText("View profile") => $url,
            trText("View on osu!") => "https://osu.ppy.sh/users/" . intval($embedUser['id']),
        ]);
        if (!empty($embedUser['join_date'])) {
            $card->Small(trText("Joined osu! {date}", ["date" => DiscordCard::Date(strtotime($embedUser['join_date']))]));
        }
        Embed::SetDiscordCard($card);
    }
} else {
    // unknown user, same page as any other 404
    return 404;
}

View::Layout("Base");
View::Script("Profile");

View::PageData("profileID", $args[0]);
View::PageData("gamemode", $args[1]);
View::PageData("profileResponse", $profileResponse);
// the api only has the role ids, the badges need the rest
View::PageData("profileRoles", Roles::For($embedUser['id']));
?>

<div class="header-img" id="profiles-header-img">

</div>

<div class="profiles-loader" id="profiles-loader">
    <?php View::Partial("Spinner"); ?>
</div>
<div otab-container="page" otab-no-replace otab-animate otab-default="profile" id="profile-outer" class="hidden" no-url-replace>

    <div class="page-container-inner">
        <warning pr-el="ranking-warning" class="hidden"><?= tr("We're still preparing your profile so a few features may be unavailable, check back in a few minutes!") ?></warning>
        <div class="user-header">
            <img id="user-pfp" pr-el="pfp">
            <div class="name">
                <div>
                    <img id="user-flag" pr-el="flag">
                    <h1 pr-el="username">USERNAME</h1>
                    <div class="groups" pr-el="roles"></div>
                </div>
                <span><i pr-el="gamemode-icon" class="osekai-gamemode-osu"></i> <?= tr("#<0/> Global", null, null, ['<span pr-el="gamemode-rank">00000</span>']) ?></span>
            </div>
            <div class="panels">
                <div pr-el="panel-allmode">
                    ALLMODE
                </div>
                <div pr-el="panel-medals" otab-button="medals">
                    MEDALS
                </div>
            </div>
        </div>
        <div class="panel hidden">
        <pre id="json-test" style="width: 100%">

        </pre>
        </div>
    </div>
    <div class="panel hidden">
    </div>
    <div class="page-container-inner main-profile">
        <div class="tabs">
            <p otab-button="profile">
                <i data-lucide="user"></i>
                <?= tr("Profile") ?>
            </p>
            <p otab-button="medals">
                <i class="osekai-goals-medals"></i>
                <?= tr("Medals") ?>
            </p>
            <p otab-button="banners">
                <i data-lucide="image"></i>
                <?= tr("Banners") ?>
            </p>
            <gamemode-selector pr-el="gamemode-selector"></gamemode-selector>
            <a pr-el="link-osu" target="_blank" tooltip="<?= tr("View on osu!") ?>">
                <i brand="osu"></i>
            </a>
        </div>
        <div class="pages">
            <div otab-name="profile" class="profile-page">
                <div class="left">
                    <div class="panel panel-profile-stats">
                        <h2><i data-lucide="user"></i> <?= tr("Account") ?></h2>
                        <div class="info-rows">
                            <div class="info-row">
                                <p><i data-lucide="calendar"></i> <?= tr("Joined osu!") ?></p>
                                <strong pr-el="osekai-statistics-joined-osu"></strong>
                            </div>
                            <div class="info-row">
                                <p><i class="osekai-logo"></i> <?= tr("Joined Osekai") ?></p>
                                <strong pr-el="osekai-statistics-joined-osekai"></strong>
                            </div>
                        </div>
                        <h2><img src="/img/branding/icon_monochrome.svg"> <?= tr("Osekai Contributions") ?></h2>
                        <div class="info-rows">
                            <div class="info-row">
                                <p><i data-lucide="message-circle"></i> <?= tr("Comments") ?></p>
                                <strong pr-el="osekai-statistics-global-comments"></strong>
                            </div>
                        </div>
                        <h2><img src="/img/branding/app-fill/medals.svg"> Osekai Medals</h2>
                        <div class="info-rows">
                            <div class="info-row">
                                <p><i data-lucide="map"></i> <?= tr("Beatmap Suggestions") ?></p>
                                <strong pr-el="osekai-statistics-medals-beatmaps"></strong>
                            </div>
                            <div class="info-row">
                                <p><i data-lucide="list-plus"></i> <?= tr("Beatmap Suggestion Upvotes") ?></p>
                                <strong pr-el="osekai-statistics-medals-votes"></strong>
                            </div>
                        </div>
                    </div>
                    <div class="panel">
                        <div class="panel-header">
                            <h1><?= tr("Comments") ?></h1>
                            <div class="left sort-toggle" id="comments_dropdown">loading</div>
                        </div>
                        <div class="divider"></div>
                        <comments-section sort-button="comments_dropdown" section="Profiles_Data" ref="<?= intval($profileResponse->content['User']['id']) ?>"
                                          id="comments" pr-el="comments"></comments-section>
                    </div>
                </div>
                <div class="right">
                    <div class="panel panel-bio" pr-el="panel-bio">
                        <div class="panel-header">
                            <h1><?= tr("About") ?></h1>
                            <button class="button cta pill-button hidden" pr-el="bio-edit"><i data-lucide="pencil"></i> <?= tr("Edit") ?></button>
                        </div>
                        <div class="divider"></div>
                        <div class="bio-content" pr-el="bio-content"></div>
                        <div class="bio-editor hidden" pr-el="bio-editor"></div>
                    </div>
                    <div class="panel">
                        <div class="panel-header">
                            <h1><?= tr("Timeline") ?></h1>
                        </div>
                        <div class="divider"></div>
                        <div id="timeline-outer"></div>
                    </div>
                    <div class="panel">
                        <div class="panel-header">
                            <h1><?= tr("Goals") ?></h1>
                            <button class="goals-help" id="goals-help" tooltip="<?= tr("What are goals?") ?>" style="display: none"><i data-lucide="circle-help"></i></button>
                        </div>
                        <div class="divider"></div>
                        <div id="goals-outer"></div>
                    </div>
                </div>
            </div>
            <div otab-name="medals" pr-el="medals-club-class">
                <div class="medals-top-panel panel">
                    <div class="content">
                        <div class="top">
                            <img pr-el="medals-club-badge">
                            <div>
                                <h1 pr-el="medals-club-name"></h1>
                                <h3 pr-el="medals-total">
                                    <span pr-el="medals-total-achieved"></span>
                                    <span pr-el="medals-total-released"></span>
                                </h3>
                            </div>
                        </div>
                        <div class="ranks" pr-el="medals-ranks">
                            <div>
                                <i data-lucide="globe"></i>
                                <?= tr("Global <0/>", null, null, ['<span pr-el="medals-global-rank"></span>']) ?>
                            </div>
                            <div>
                                <img pr-el="flag">
                                <?= tr("Country <0/>", null, null, ['<span pr-el="medals-country-rank"></span>']) ?>
                            </div>
                        </div>
                        <div class="bottom">
                            <div class="next-content">
                                <div class="left">
                                    <?= tr("<0/> Achieved", null, null, ['<h4 pr-el="medals-percentage"></h4>']) ?>
                                </div>
                                <div class="right" pr-el="medals-club-next">
                                    <h4 pr-el="medals-club-next-togo"></h4>
                                    <img pr-el="medals-club-next-badge">
                                    <span pr-el="medals-club-next-name"></span>
                                </div>
                            </div>
                            <div pr-el="medals-progressbar"></div>
                        </div>
                    </div>
                    <div id="medal-graph"></div>
                </div>
                <div class="medals-favourite">
                    <div class="medals-rarest">
                        <div class="medals-rarest-header">
                            <p><i data-lucide="gem"></i> <?= tr("Rarest Medals") ?></p>
                            <div class="toggle-text">
                                <input type="checkbox" class="checkbox" id="rarest-show-packs" pr-el="medals-rarest-packs">
                                <label for="rarest-show-packs"><?= tr("Show Packs") ?></label>
                            </div>
                        </div>
                        <div class="medals-rarest-carousel" pr-el="medals-rarest-carousel">
                            <button class="medals-rarest-arrow prev" pr-el="medals-rarest-prev"><i data-lucide="chevron-left"></i></button>
                            <div class="medals-rarest-scroller">
                                <div class="medals-rarest-track" pr-el="medals-rarest-list"></div>
                            </div>
                            <button class="medals-rarest-arrow next" pr-el="medals-rarest-next"><i data-lucide="chevron-right"></i></button>
                        </div>
                    </div>
                    <div class="medals-favourite-outer" pr-el="medal-favourite"></div>
                </div>
                <div class="medals-lower">
                    <div class="panel">
                        <h1><?= tr("Medal History") ?></h1>
                        <div class="divider"></div>
                        <div id="medal-history-outer"></div>
                    </div>
                    <div class="panel medals-unachieved">
                        <div class="panel-header">
                            <h1><?= tr("Medals to Achieve") ?></h1>
                            <searchable-dropdown id="unachieved-sort" searchable="false"></searchable-dropdown>
                        </div>
                        <div class="divider"></div>
                        <div id="medals-unachieved-outer"></div>
                    </div>
                </div>
            </div>
            <div otab-name="banners" id="banners-outer">
            </div>
        </div>
    </div>

</div>
<div class="footer">
    <div class="center">
        <?php View::Partial("Footer"); ?>
    </div>
</div>
