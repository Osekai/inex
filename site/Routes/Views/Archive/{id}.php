<?php

use App\Archive;
use App\Text;
use Site\DataControllers\Archive\Featured;
use Site\DataControllers\Archive\Groups;
use Site\DataControllers\Archive\Versions;
use Tirian\Frontend\DiscordCard;
use Tirian\Frontend\Embed;
use Tirian\Frontend\Markdown;
use Tirian\Frontend\View;
use Tirian\Permissions;
use Tirian\Plugins\Session\Session;
use Tirian\Routing;

// numbers only
if (isset(Routing::$arguments["id"]) && !ctype_digit(Routing::$arguments["id"])) {
    return 404;
}

$archive = Versions::GetAll();
$groups = Groups::GetAll();

$cur_version = null;
if (isset(Routing::$arguments["id"])) {
    foreach ($archive->content as $version) {
        if ($version['ID'] == Routing::$arguments["id"]) {
            $cur_version = $version;
        }
    }
}
// old eclipse links, matched by version name
if (isset($_GET['legacy'])) {
    $legacy = Archive::CleanVersion($_GET['legacy']);
    foreach ($archive->content as $version) {
        if ($version['Version'] == $legacy) {
            View::Redirect("/archive/" . $version['ID']);
        }
    }
    View::Redirect("/archive");
}

if ($cur_version == null) {
    Embed::SetTitle("Osekai Archive");
    Embed::SetDescription(trText("Explore and download a dedicated archive of past osu! versions, from 2007 to now!"));

    if (DiscordCard::Wanted()) {
        $published = [];
        $downloads = 0;
        $archivers = [];
        foreach ($archive->content as $version) {
            if ($version['Published'] != 1) continue;
            $published[] = $version;
            $downloads += (int)$version['Analytics_Downloads'];
            if ($version['Meta_Archiver_ID'] !== null) {
                $archivers[$version['Meta_Archiver_ID']] = true;
            }
        }

        $link = function ($version, $after = "") {
            return ["text" => trim($version['Meta_Name'] . " " . $version['Version']), "url" => "/archive/" . $version['ID'], "after" => $after];
        };

        $card = new DiscordCard("#4763eb");
        $card->Header("Osekai Archive", "/archive", [], "", null, "", DiscordCard::Escape(Embed::$description));
        $card->Gallery([["url" => "/img/home/apps/archive.png"]]);
        $card->Small(implode(" · ", [
            "**" . trText("{count, plural, one {# version} other {# versions}}", ["count" => count($published)]) . "**",
            trText("{count, plural, one {# download} other {# downloads}}", ["count" => $downloads]),
            trText("{count, plural, one {# archiver} other {# archivers}}", ["count" => count($archivers)]),
        ]));
        $card->Line();

        $popular = $published;
        usort($popular, function ($a, $b) {
            return $b['Analytics_Downloads'] <=> $a['Analytics_Downloads'];
        });
        $links = [];
        foreach (array_slice($popular, 0, 5) as $version) {
            $links[] = $link($version, "(" . trText("{count, plural, one {# download} other {# downloads}}", ["count" => (int)$version['Analytics_Downloads']]) . ")");
        }
        if (count($links) > 0) {
            $card->LongText("### " . trText("Most Downloaded"));
            $card->LinkList($links);
            $card->Line();
        }

        $links = [];
        foreach (Featured::GetActive()->content as $feature) {
            $links[] = $link(["ID" => $feature['Version_ID']] + $feature);
        }
        $card->Fold(trText("Featured"), "", function ($card) use ($links) {
            $card->LinkList(array_slice($links, 0, 5));
        });

        $recent = [];
        foreach ($published as $version) {
            if ($version['Meta_Archival_Date'] !== null) {
                $recent[] = $version;
            }
        }
        usort($recent, function ($a, $b) {
            return $b['Meta_Archival_Date'] <=> $a['Meta_Archival_Date'];
        });
        $links = array_map($link, array_slice($recent, 0, 5));
        $card->Fold(trText("Recently Added"), "", function ($card) use ($links) {
            $card->LinkList($links);
        });

        $links = [];
        foreach ($published as $version) {
            if (substr($version['Release_Date'], 5, 5) === date("m-d")) {
                $links[] = $link($version, "(" . substr($version['Release_Date'], 0, 4) . ")");
            }
        }
        $card->Fold(trText("On This Day"), "", function ($card) use ($links) {
            $card->LinkList(array_slice($links, 0, 10));
        });

        $card->Buttons([trText("Browse versions") => "/archive"]);
        Embed::SetDiscordCard($card);
    }
} else {
    Embed::SetTitle("Osekai Archive / " . $cur_version['Version']);
    Embed::SetDescription(trText("osu! {version}, released {date}", ["version" => $cur_version['Version'], "date" => $cur_version['Release_Date']]));
    if ($cur_version['Thumbnail'] != null) {
        Embed::SetImage($cur_version['Thumbnail']);
    }

    if ($cur_version['Published'] == 1 && DiscordCard::Wanted()) {
        $full = Versions::Get($cur_version['ID'])->content;
        $url = "/archive/" . $full['ID'];

        $title = $full['Version'];
        if ($full['Meta_Name'] != null) {
            $title = $full['Meta_Name'] . " " . $full['Version'];
        }

        $images = [];
        foreach ($full['Screenshots'] as $screenshot) {
            $images[] = [
                "url" => $screenshot['Thumb'],
                "alt" => $screenshot['Game_Screen'],
            ];
        }

        $card = new DiscordCard("#4763eb");
        $card->Header($title, $url);
        $card->Gallery(array_slice($images, 0, DiscordCard::MAX_IMAGES));

        $info = [];
        foreach ($groups->content as $group) {
            if ($group['ID'] == $full['Group_ID']) {
                $info[] = "**" . DiscordCard::Escape($group['Group_Name']) . "**";
            }
        }
        $info[] = trText("{count, plural, one {# download} other {# downloads}}", ["count" => (int)$full['Analytics_Downloads']]);
        $info[] = trText("{count, plural, one {# view} other {# views}}", ["count" => (int)$full['Analytics_Views']]);
        $card->Small(implode(" · ", $info));
        $card->Line();

        $card->Fold(trText("Description"), "", function ($card) use ($full) {
            foreach (Text::DiscordBlocks(Markdown::Parse($full['Meta_Description'], false)) as $block) {
                $card->LongText($block);
            }
        });
        $card->Buttons([trText("View version") => $url]);

        // midnight would be the day before west of the uk
        $released = DiscordCard::Date(strtotime($full['Release_Date'] . " 12:00 UTC"));
        if ($full['Archiver_Name'] != null) {
            $card->Small(trText("Released {date}, archived by {user}", [
                "date" => $released,
                "user" => DiscordCard::Link($full['Archiver_Name'], "/profiles/" . $full['Meta_Archiver_ID']),
            ]));
        } else {
            $card->Small(trText("Released {date}", ["date" => $released]));
        }
        Embed::SetDiscordCard($card);
    }
}

$can_see_unpublished = Archive::CanSeeUnpublished();
$can_edit = Permissions::Has("archive.admin.version.edit")
    || Permissions::Has("archive.admin.version.screenshots")
    || Permissions::Has("archive.admin.version.upload")
    || Permissions::Has("archive.admin.version.publish")
    || Permissions::Has("archive.admin.version.delete");

$default_group = "";
if (count($groups->content) > 0) {
    $default_group = "group-" . $groups->content[0]['ID'];
}

View::Layout("Base");
View::Script("Archive");
View::PageData("archive_preload", $archive->Return());
View::PageData("archive_groups_preload", $groups->Return());
View::PageData("archive_featured_preload", Featured::GetActive()->Return());
?>
<div class="archive-outer" otab-container="page" otab-no-replace otab-animate otab-no-history otab-default="<?= $cur_version == null ? "home" : "version" ?>" no-url-replace>
    <button class="archive-sidebar-handle" id="archive_sidebar_open" tooltip="<?= tr("Browse versions") ?>"><i data-lucide="chevron-right"></i></button>
    <div class="archive-sidebar-backdrop" id="archive_sidebar_backdrop"></div>
    <div class="archive-sidebar" otab-container="sidebar" otab-no-replace otab-animate otab-default="<?= $default_group ?>">
        <div class="sidebar-md-toolbar">
            <div class="input-container">
                <i data-lucide="search"></i>
                <input type="text" class="input" placeholder="<?= tr("search") ?>" id="version_search">
                <button class="hidden" id="version_search_clear"><i data-lucide="x"></i></button>
            </div>
            <button class="button square" id="archive_home" tooltip="<?= tr("Archive Home") ?>"><i data-lucide="home"></i></button>
            <?php if (Session::LoggedIn()) { ?>
                <button class="archive-submit-button" submit-version tooltip="<?= tr("Got a version we don't have? Send it to us!") ?>"><i data-lucide="upload"></i> <span><?= tr("Submit") ?></span></button>
            <?php } else { ?>
                <a class="archive-submit-button" href="/login"><i data-lucide="log-in"></i> <span><?= tr("Log in to submit") ?></span></a>
            <?php } ?>
            <?php if ($can_see_unpublished) { ?>
                <a href="/archive/admin" class="button square" tooltip="Archive Admin"><i data-lucide="shield"></i></a>
            <?php } ?>
            <button class="button square archive-sidebar-close" id="archive_sidebar_close"><i data-lucide="x"></i></button>
        </div>
        <div class="archive-sidebar-inner">
            <div class="archive-pages">
                <?php foreach ($groups->content as $group) { ?>
                    <a otab-button="group-<?= $group['ID'] ?>"><?= htmlspecialchars($group['Group_Name']) ?></a>
                <?php } ?>
                <?php if ($can_see_unpublished) { ?>
                    <a otab-button="unpublished">Unpublished</a>
                <?php } ?>
            </div>
            <div class="archive-years" id="archive-years"></div>
            <div class="archive-versions">
                <?php foreach ($groups->content as $group) { ?>
                    <div otab-name="group-<?= $group['ID'] ?>" class="panel" id="sidebar-group-<?= $group['ID'] ?>"></div>
                <?php } ?>
                <?php if ($can_see_unpublished) { ?>
                    <div otab-name="unpublished" class="panel" id="sidebar-unpublished"></div>
                <?php } ?>
            </div>
            <div class="panel archive-search-results">
                <div class="scroll" id="search-results"></div>
            </div>
        </div>
    </div>
    <div class="archive-content" id="main-col">
        <div otab-name="home" class="archive-home">
            <div class="archive-home-welcome">
                <div class="left">
                    <img src="/img/branding/app/archive.svg" alt="">
                    <h1><?= tr("Welcome to <0/>", null, null, ['<strong>Osekai Archive</strong>']) ?></h1>
                </div>
                <p id="home_subtitle"></p>
            </div>
            <button class="button cta pill-button archive-browse-button" id="archive_browse"><i data-lucide="library"></i> <?= tr("Browse versions") ?></button>
            <div class="panel archive-home-stats" id="home_stats"></div>
            <div class="archive-featured" id="home_featured"></div>
            <div class="archive-home-columns">
                <div class="archive-home-side">
                    <div class="archive-home-submit">
                        <img src="/img/branding/app/archive.svg" alt="">
                        <h1><?= tr("Got an old osu! version?") ?></h1>
                        <p><?= tr("Help us keep osu!'s history alive. If you've got a version we don't have yet, send it our way!") ?></p>
                        <?php if (Session::LoggedIn()) { ?>
                            <button class="button cta pill-button" submit-version><?= tr("Submit a version") ?></button>
                        <?php } else { ?>
                            <a class="button cta pill-button" href="/login"><?= tr("Log in to submit a version") ?></a>
                        <?php } ?>
                    </div>
                    <div class="panel" id="home_popular_panel">
                        <h1><i data-lucide="download"></i> <?= tr("Most Downloaded") ?></h1>
                        <div class="divider"></div>
                        <div class="archive-list" id="home_popular"></div>
                    </div>
                </div>
                <div class="archive-home-main">
                    <div class="panel" id="home_recent_panel">
                        <h1><i data-lucide="clock"></i> <?= tr("Recently Added") ?></h1>
                        <div class="divider"></div>
                        <div class="archive-list" id="home_recent"></div>
                    </div>
                    <div class="panel" id="home_today_panel">
                        <h1><i data-lucide="calendar"></i> <?= tr("On This Day") ?></h1>
                        <div class="divider"></div>
                        <div class="archive-list" id="home_today"></div>
                    </div>
                </div>
            </div>
        </div>
        <div otab-name="version" otab-container="versiontab" otab-no-replace otab-default="info">
            <div class="archive-version-toolbar">
                <button id="back" class="archive-back button pill-button"><i data-lucide="chevron-left"></i> <?= tr("Back") ?></button>
                <?php if ($can_edit) { ?>
                    <div class="archive-version-tabs">
                        <a otab-button="info">Info</a>
                        <a otab-button="edit">Edit</a>
                    </div>
                <?php } ?>
            </div>
            <div otab-name="info" class="archive-version-stack" id="version_stack"></div>
            <template id="version_template">
                <div class="archive-version">
                    <div class="panel archive-hero" id="version_header">
                        <div class="archive-carousel" id="version_carousel">
                            <div class="archive-carousel-viewport">
                                <div class="archive-carousel-container" id="version_screenshots"></div>
                            </div>
                            <button class="archive-carousel-arrow prev" id="version_carousel_prev"><i data-lucide="chevron-left"></i></button>
                            <button class="archive-carousel-arrow next" id="version_carousel_next"><i data-lucide="chevron-right"></i></button>
                        </div>
                        <div class="archive-carousel-dots" id="version_carousel_dots"></div>
                        <div class="archive-hero-title">
                            <div class="archive-hero-name">
                                <h1 id="version_name"></h1>
                                <span class="archive-version-pill" id="version_version"></span>
                            </div>
                            <h3 id="version_release"></h3>
                        </div>
                        <div class="archive-hero-toolbar">
                            <div class="archive-archiver" id="version_archiver"></div>
                            <div class="archive-hero-stats">
                                <p><i data-lucide="eye"></i> <span id="version_views"></span></p>
                                <p><i data-lucide="download"></i> <span id="version_downloads"></span></p>
                            </div>
                            <div class="archive-version-download" id="version_download"></div>
                        </div>
                    </div>
                    <div class="archive-version-columns">
                        <div class="main-left">
                            <div class="panel">
                                <div class="panel-header">
                                    <h1><?= tr("Comments") ?></h1>
                                    <div class="left sort-toggle" id="comments_dropdown"><?= tr("loading") ?></div>
                                </div>
                                <div class="divider"></div>
                                <comments-section sort-button="comments_dropdown" section="Archive_Versions" ref="<?= $cur_version == null ? "" : intval($cur_version['ID']) ?>" id="comments"></comments-section>
                            </div>
                        </div>
                        <div class="main-right">
                            <div class="archive-warnings" id="version_warnings"></div>
                            <div class="panel" id="version_description_panel">
                                <div class="panel-header">
                                    <h1><?= tr("Description") ?></h1>
                                </div>
                                <div class="divider"></div>
                                <div class="archive-description" id="version_description"></div>
                            </div>
                            <div class="panel" id="version_changelog_panel">
                                <div class="panel-header">
                                    <h1><?= tr("Changelog") ?></h1>
                                    <a id="version_changelog_link" class="button cta pill-button" target="_blank"><?= tr("View on osu!") ?></a>
                                </div>
                                <div class="divider"></div>
                                <div class="archive-description" id="version_changelog"></div>
                                <div class="archive-changelog" id="version_changelog_entries"></div>
                            </div>
                            <div class="panel" id="version_mirrors_outer">
                                <div class="panel-header">
                                    <h1><?= tr("Mirrors") ?></h1>
                                </div>
                                <div class="divider"></div>
                                <div class="archive-mirrors">
                                    <div class="archive-mirrors-list" id="version_mirrors"></div>
                                </div>
                            </div>
                            <div class="panel" id="version_video_panel">
                                <div class="panel-header">
                                    <h1><?= tr("Video") ?></h1>
                                </div>
                                <div class="divider"></div>
                                <div class="archive-video" id="version_video"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
            <?php if ($can_edit) { ?>
                <div otab-name="edit" class="archive-editor" id="editor"></div>
            <?php } ?>
        </div>
        <div class="main-footer">
            <?php View::Partial("Footer"); ?>
        </div>
    </div>
</div>
