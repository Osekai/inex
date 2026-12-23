<?php

use Tirian\Frontend\Assets;

return function () {
    $time = round((microtime(true) - $_SERVER["REQUEST_TIME_FLOAT"]) * 1000, 1) . " ms";
    ?>
    <div class="footer-inner">
        <div class="footer-top">
            <div class="footer-left">
                <img src="/img/branding/logo_monochrome.svg" alt="Osekai">
            </div>
            <div class="footer-right">
                <div class="follow">
                    <h1><?= tr("Follow us!") ?></h1>
                    <div>
                        <a tooltip="Discord" href="https://discord.gg/Rj3AYEkJj4"><i brand="discord"></i></a>
                        <a tooltip="Bluesky" href="https://bsky.app/profile/osekai.net"><i brand="bluesky"></i></a>
                        <a tooltip="osu! Medal Hunters Discord" href="https://discord.gg/8qpNTs6"><img src="/img/omh.svg" alt="osu! Medal Hunters"></a>
                    </div>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="footer-left">
                <div>
                    <a href="/legal/privacy"><?= tr("Privacy Policy") ?></a>
                    <a href="/legal/contact"><?= tr("Contact Us") ?></a>
                    <a href="/guidelines"><?= tr("Community Guidelines") ?></a>
                    <a href="/legal/licences"><?= tr("Licences") ?></a>
                </div>
                <div>
                    <a href="https://github.com/osekai/inex"><?= tr("Source Code") ?></a>
                    <a href="https://github.com/osekai/inex/issues/new"><?= tr("Report Bugs") ?></a>
                </div>
            </div>
            <a class="footer-right" href="https://untone.uk">
                <img src="https://untone.uk/public/img/branding/white_textmark.svg" alt="UNTONE">
            </a>
        </div>
    </div>
    <div class="footer-inner footer-time">
        <small><?= tr("Rendered in {time} / Application Revision {revision}", ["time" => $time, "revision" => Assets::Revision()]) ?></small>
    </div>
    <?php
};
