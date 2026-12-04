<?php

$nav = [
    //'/' => ['label' => 'home', 'icon' => '/public/img/branding/app/home.svg'],
    '/medals' => ['label' => 'medals', 'icon' => '/public/img/branding/app/medals.svg'],
    '/badges' => ['label' => 'badges', 'icon' => '/public/img/branding/app/badges.svg'],
    '/rankings' => ['label' => 'rankings', 'icon' => '/public/img/branding/app/rankings.svg'],
    '/profiles' => ['label' => 'profiles', 'icon' => '/public/img/branding/app/profiles.svg'],
    '/archive' => ['label' => 'archive', 'icon' => '/public/img/branding/app/snapshots.svg'],
];

$current = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';

foreach ($nav as $url => $item) {
    $active = $url === '/' ? $current === '/' : str_starts_with($current, $url);
    if ($active) {
        $nav[$url]['active'] = true;
        $nav[$url]['icon'] = str_replace('app', 'app-fill', $item['icon']);
    }   
}


$unreadNotifs = 0;
if (\Database\Session::LoggedIn()) {
    $unreadNotifs = Data\Notifications\Utils::UnreadCount();
}

use Database\Session; ?>

<div dropdown-mode="legacy" dropdown="settings-dropdown" class="settings-popup">
    <div>
        <div class="header">
            <div>

                <i data-lucide="cog" class="close-button"></i>
                <h1><?= tr("Settings") ?></h1>
            </div>
            <button dropdown-button="settings-dropdown">
                <i data-lucide="x"></i>
            </button>
        </div>
        <div id="settings-v2-outer" class="settings">

        </div>
    </div>
</div>
<div class="navbar" bug="navbar" bug-name="Navbar">
    <a class="skip-link" href='#main'><?= tr("Skip to content") ?></a>
    <div class="navbar-upper">
        <div class="navbar-left">
            <a href="/">
                <img src="/public/img/branding/icon_monochrome.svg" class="logo">
            </a>
            <div class="navbar-links desktop">
                <?php foreach ($nav as $url => $item) { ?>
                    <a href="<?= $url ?>" class="<?= !empty($item['active']) ? 'active' : '' ?>">
                        <?php if ($item['icon']) { ?><img src="<?= $item['icon'] ?>" alt=""><?php } ?>
                        <?= $item['label'] ?>
                    </a>
                <?php } ?>
            </div>
            <div class="navbar-links mobile">
                <div class="navbar-burger" dropdown-button="apps-dropdown">
                    <i data-lucide="menu"></i>
                </div>
            </div>
        </div>
        <div class="navbar-right">
            <div class="navbar-pfp-container">

                <?php
                if (DEV) {
                    ?>
                    <a class="navbar-right-button navbar-dev-button" tooltip="log in as other user"
                       dropdown-button="dev-login-dropdown">
                        <i data-lucide="user-cog"></i>
                    </a>
                    <div dropdown-mode="legacy" dropdown="dev-login-dropdown"
                         class="navbar-pfp-dropdown navbar-pfp-dropdown-hidden">
                        <h1>Log in as other user</h1>
                        <form action="/oauth" method="get" class="navbar-dev-login">
                            <input class="input" type="number" name="devid" placeholder="osu! user id" required>
                            <label class="navbar-pfp-dropdown-item">
                                <input class="checkbox" type="checkbox" name="fresh">
                                Fresh user (wipes their data)
                            </label>
                            <button class="button" type="submit">Log in</button>
                        </form>
                    </div>
                    <?php
                }
                ?>

                <a class="navbar-right-button navbar-language-button<?= \Localization\Translations::PickerEnabled() ? "" : " hidden" ?>" tooltip="<?= tr("language") ?>"
                   dropdown-button="language-dropdown">
                    <img src="<?= \Localization\Languages::$flagPath . \Localization\Languages::Get(\Localization\Translations::Locale())['Flag'] ?>.svg" alt="">
                </a>
                <div dropdown-mode="legacy" dropdown="language-dropdown"
                     class="navbar-pfp-dropdown navbar-pfp-dropdown-hidden navbar-language-dropdown">
                    <h1><?= tr("Language") ?></h1>
                    <div id="language-picker" class="language-picker"></div>
                </div>

                <?php
                if (Session::LoggedIn()) {
                    ?>

                    <a class="navbar-right-button" id="process-state-button" tooltip="<?= tr("process state") ?>"
                       dropdown-button="process-dropdown">
                        <div class="radial-progress"></div>
                    </a>
                    <a dropdown-button="bugs" tooltip="<?= tr("suggestions / bugs") ?>"
                       class="navbar-right-button"><i data-lucide="bug"></i></a>
                    <div dropdown-mode="legacy" dropdown="bugs"
                         class="navbar-pfp-dropdown navbar-pfp-dropdown-hidden">
                        <h1><?= tr("Help us make Osekai better") ?></h1>
                        <div id="bug-reporter-bug" class="button"><?= tr("Report a bug") ?></div>
                        <div id="bug-reporter-feedback" class="button"><?= tr("Feature request / Other feedback") ?></div>
                    </div>
                    <a class="navbar-right-button" tooltip="<?= tr("settings") ?>" dropdown-button="settings-dropdown">
                        <i data-lucide="cog"></i>
                    </a>
                    <a class="navbar-right-button" tooltip="<?= tr("notifications") ?>" id="notif-button"
                       dropdown-button="notifs-dropdown">
                        <i data-lucide="bell"></i>
                        <?php
                        if ($unreadNotifs > 0) {
                            ?>
                            <div class="notification-pill" id="notif-pill">
                                <?= $unreadNotifs ?>
                            </div>
                            <?php
                        }
                        ?>
                    </a>

                    <div dropdown-mode="legacy" dropdown="notifs-dropdown" id="notifications-overlay"
                         class="notifications-overlay">
                        <h1>
                            <i data-lucide="bell"></i>
                            <?= tr("Notifications") ?>
                        </h1>
                        <div id="notifications" class="notification-list"></div>
                    </div>
                    <?php
                } else {
                    ?>
                    <a tooltip="<?= tr("report a bug") ?>" class="navbar-right-button"
                       href="https://github.com/Osekai/inex/issues/new/">
                        <i data-lucide="bug"></i>
                    </a>
                    <?php
                }
                ?>

                <div dropdown-mode="legacy" dropdown="settings-dropdown-old"
                     class="navbar-pfp-dropdown navbar-pfp-dropdown-hidden">
                    <h1><?= tr("Settings") ?></h1>
                    <label setting-item="global.profileLinks" class="navbar-pfp-dropdown-item">
                        <p><?= tr("Where to go when clicking on a profile?") ?></p>
                        <fieldset>

                        </fieldset>
                    </label>
                </div>
                <div dropdown-mode="legacy" dropdown="process-dropdown"
                     class="navbar-pfp-dropdown navbar-pfp-dropdown-hidden" id="process-state-ui">

                </div>
            </div>
            <div class="navbar-pfp-container">
                <button dropdown-button="pfp-dropdown"><img class="pfp"
                                                            src="<?= Database\Session::GetPFP() ?>"
                                                            alt="<?= tr("Your Profile Picture") ?>"></button>
                <div dropdown-mode="legacy" dropdown="pfp-dropdown"
                     class="navbar-pfp-dropdown navbar-pfp-dropdown-hidden"
                     id="navbar-profile-dropdown">
                    <?php
                    if (Session::LoggedIn()) {
                        ?>
                        <a class="navbar-pfp-dropdown-header"
                           href="/profiles/<?= Session::UserData()['id'] ?>">
                            <img src="<?= Database\Session::UserData()['avatar_url'] ?>"
                                 alt="<?= tr("Your Profile Picture") ?>">
                            <div>
                                <h1>
                                    <?= Database\Session::UserData()['username'] ?>
                                    <div id="roles"></div>
                                </h1>
                            </div>
                        </a>
                        <a no-url-replace href="/profiles/<?= Session::UserData()['id'] ?>"
                           class="navbar-pfp-dropdown-item"><i data-lucide="user"></i><?= tr("Your profile") ?></a>
                        <a no-url-replace href="https://osu.ppy.sh/u/<?= Session::UserData()['id'] ?>"
                           class="navbar-pfp-dropdown-item"><i data-lucide="user"></i><?= tr("Your profile on osu!") ?></a>
                        <a href="/logout" class="navbar-pfp-dropdown-item"><i data-lucide="log-out"></i><?= tr("Log Out") ?></a>
                    <?php } else {
                        ?>
                        <a href="/login" class="navbar-pfp-dropdown-item"><i simple-icon="osu"></i> <?= tr("Log in with osu!") ?></a>
                    <?php } ?>
                    <div class="debug">
                        <h3>Debug Options</h3>
                        <a onclick="window.debug()">Debug timings (backend)</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="navbar-trim">

    </div>
    <div class="loader-trim" id="request-loader">

    </div>
</div>
<div dropdown-mode="legacy" dropdown="apps-dropdown" class="apps-dropdown navbar-apps-dropdown">
    <?php foreach ($nav as $url => $item) { ?>
        <a href="<?= $url ?>" class="<?= !empty($item['active']) ? 'active' : '' ?>">
            <?php if ($item['icon']) { ?><img src="<?= $item['icon'] ?>" alt=""><?php } ?>
            <?= $item['label'] ?>
        </a>
    <?php } ?>
</div>
<div class="page-container" id="main">
    <?= $page; ?>
</div>
<div class="footer hidden">
    <small><?= tr("Rendered in {time} / Application Revision {revision}", ["time" => "{TIME}", "revision" => ApplicationVersion::revision()]) ?></small>
</div>