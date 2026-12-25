<?php

use Site\DataControllers\Badges;
use Site\DataControllers\Medals;
use Site\DataControllers\Rankings;
use Tirian\Database\Connection;
use Tirian\Frontend\Sitemap;

Sitemap::Cached(86400, function () {
    Sitemap::Add("/");

    Sitemap::Add("/medals");
    Sitemap::Add("/badges");
    Sitemap::Add("/rankings");
    Sitemap::Add("/profiles");
    Sitemap::Add("/archive");

    Sitemap::Add("/omh/retro_achiever");
    Sitemap::Add("/guidelines");
    Sitemap::Add("/legal/licences");
    Sitemap::Add("/legal/privacy");
    Sitemap::Add("/legal/contact");

    foreach (Medals::GetAll()->content as $medal) {
        Sitemap::Add("/medals/" . rawurlencode($medal["Name"]));
    }

    foreach (Badges::GetAll()->content as $badge) {
        Sitemap::Add("/badges/" . rawurlencode($badge["Name"]));
    }

    foreach (Rankings::PAGES as $ranking) {
        Sitemap::Add("/rankings/" . $ranking);
    }

    // not Versions::GetAll, admins get unpublished ones from it and this is cached for everyone
    $versions = Connection::execSimpleSelect("SELECT ID FROM Archive_Versions WHERE Published = 1 ORDER BY Release_Date DESC");
    foreach ($versions as $version) {
        Sitemap::Add("/archive/" . $version["ID"]);
    }
});
