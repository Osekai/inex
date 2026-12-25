<?php

use App\Apps;
use Site\DataControllers\Notifications;
use Site\DataControllers\Users;
use Tirian\Config\FrameworkConfig;

return function () {
    $user = Users::Current();
    $avatar = "https://osu.ppy.sh/assets/images/avatar-guest.8a2df920.png";
    if ($user !== null) {
        $avatar = $user["avatar_url"];
    }
    $unreadNotifs = 0;
    if ($user !== null) {
        $unreadNotifs = Notifications::UnreadCount($user["id"]);
    }
    ?>
    <div dropdown="settings-dropdown" dropdown-inline class="settings-popup" id="settings-popup">
        <div>
            <div class="header">
                <div>
                    <i data-lucide="cog"></i>
                    <h1><?= tr("Settings") ?></h1>
                </div>
                <button dropdown-close>
                    <i data-lucide="x"></i>
                </button>
            </div>
            <div id="settings" class="settings"></div>
        </div>
    </div>
    <div class="navbar" bug="navbar" bug-name="Navbar">
        <a class="skip-link" href="#main"><?= tr("Skip to content") ?></a>
        <div class="navbar-upper">
            <div class="navbar-left">
                <a href="/">
                    <img src="/img/branding/icon_monochrome.svg" class="logo" alt="Osekai">
                </a>
                <div class="navbar-links desktop">
                    <?php foreach (Apps::ALL as $url => $app) { ?>
                        <?php $active = Apps::IsActive($url); ?>
                        <a href="<?= $url ?>" class="<?= $active ? "active" : "" ?>">
                            <img src="<?= Apps::Icon($app, $active) ?>" alt="">
                            <?= $app ?>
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
                    <?php if (FrameworkConfig::IsDev()) { ?>
                        <a class="navbar-right-button navbar-dev-button" tooltip="log in as other user" dropdown-button="dev-login-dropdown">
                            <i data-lucide="user-cog"></i>
                        </a>
                        <div dropdown="dev-login-dropdown" dropdown-inline dropdown-pos="bottom-end" class="navbar-pfp-dropdown">
                            <h1>Log in as other user</h1>
                            <form action="/dev/login" method="get" class="navbar-dev-login">
                                <input class="input" type="number" name="id" placeholder="osu! user id" required>
                                <label class="navbar-pfp-dropdown-item">
                                    <input class="checkbox" type="checkbox" name="fresh">
                                    Fresh user (wipes their data)
                                </label>
                                <button class="button" type="submit">Log in</button>
                            </form>
                        </div>
                    <?php } ?>
                    <?php if ($user !== null) { ?>
                        <a class="navbar-right-button" id="process-state-button" tooltip="<?= tr("process state") ?>" dropdown-button="process-dropdown">
                            <div class="radial-progress"></div>
                        </a>
                        <div dropdown="process-dropdown" dropdown-inline dropdown-pos="bottom-end" class="navbar-pfp-dropdown" id="process-state-ui"></div>
                    <?php } ?>
                    <a class="navbar-right-button" tooltip="<?= tr("settings") ?>" dropdown-button="settings-dropdown">
                        <i data-lucide="cog"></i>
                    </a>
                    <?php if ($user !== null) { ?>
                        <a dropdown-button="bugs" tooltip="<?= tr("suggestions / bugs") ?>" class="navbar-right-button">
                            <i data-lucide="bug"></i>
                        </a>
                        <div dropdown="bugs" dropdown-inline dropdown-pos="bottom-end" class="navbar-pfp-dropdown">
                            <h1><?= tr("Help us make Osekai better") ?></h1>
                            <button id="bug-reporter-bug" class="button" dropdown-close><?= tr("Report a bug") ?></button>
                            <button id="bug-reporter-feedback" class="button" dropdown-close><?= tr("Feature request / Other feedback") ?></button>
                        </div>
                        <a class="navbar-right-button" tooltip="<?= tr("notifications") ?>" id="notif-button" dropdown-button="notifs-dropdown">
                            <i data-lucide="bell"></i>
                            <?php if ($unreadNotifs > 0) { ?>
                                <div class="notification-pill" id="notif-pill">
                                    <?= $unreadNotifs ?>
                                </div>
                            <?php } ?>
                        </a>
                        <div dropdown="notifs-dropdown" dropdown-inline id="notifications-overlay" class="notifications-overlay">
                            <h1>
                                <i data-lucide="bell"></i>
                                <?= tr("Notifications") ?>
                            </h1>
                            <div id="notifications" class="notification-list"></div>
                        </div>
                    <?php } else { ?>
                        <a tooltip="<?= tr("report a bug") ?>" class="navbar-right-button" href="https://github.com/Osekai/inex/issues/new/">
                            <i data-lucide="bug"></i>
                        </a>
                    <?php } ?>
                </div>
                <div class="navbar-pfp-container">
                    <button dropdown-button="pfp-dropdown">
                        <img class="pfp" src="<?= e($avatar) ?>" alt="<?= tr("Your Profile Picture") ?>">
                    </button>
                    <div dropdown="pfp-dropdown" dropdown-inline dropdown-pos="bottom-end" class="navbar-pfp-dropdown">
                        <?php if ($user !== null) { ?>
                            <a no-url-replace class="navbar-pfp-dropdown-header" href="/profiles/<?= $user["id"] ?>"
                               style="--user-header-image: url('<?= e($user["cover_url"]) ?>')">
                                <img src="<?= e($avatar) ?>" alt="<?= tr("Your Profile Picture") ?>">
                                <div>
                                    <h1>
                                        <?= e($user["username"]) ?>
                                        <div id="roles"></div>
                                    </h1>
                                </div>
                            </a>
                            <a no-url-replace href="/profiles/<?= $user["id"] ?>" class="navbar-pfp-dropdown-item"><i data-lucide="user"></i><?= tr("Your profile") ?></a>
                            <a no-url-replace href="https://osu.ppy.sh/u/<?= $user["id"] ?>" class="navbar-pfp-dropdown-item"><i data-lucide="user"></i><?= tr("Your profile on osu!") ?></a>
                            <a href="/logout" class="navbar-pfp-dropdown-item"><i data-lucide="log-out"></i><?= tr("Log Out") ?></a>
                        <?php } else { ?>
                            <a href="/login" class="navbar-pfp-dropdown-item"><i brand="osu"></i> <?= tr("Log in with osu!") ?></a>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="navbar-trim"></div>
        <div class="loader-trim loader-hidden" id="request-loader"></div>
    </div>
    <div dropdown="apps-dropdown" dropdown-inline class="navbar-apps-dropdown">
        <?php foreach (Apps::ALL as $url => $app) { ?>
            <?php $active = Apps::IsActive($url); ?>
            <a href="<?= $url ?>" class="<?= $active ? "active" : "" ?>">
                <img src="<?= Apps::Icon($app, $active) ?>" alt="">
                <?= $app ?>
            </a>
        <?php } ?>
    </div>
    <?php
};
