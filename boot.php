<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\AdminAccess;
use App\Analytics;
use App\Weblate;
use Site\AppConfig;
use Site\DataControllers\Users;
use Tirian\App;
use Tirian\Plugins\Admin\Admin;
use Tirian\Plugins\CycloneAnalytics\CycloneAnalytics;
use Tirian\Plugins\Deploy\Deploy;
use Tirian\Plugins\ErrorCollector\ErrorCollector;
use Tirian\Plugins\Memcache\Memcache;
use Tirian\Plugins\OauthLogin\OauthLogin;
use Tirian\Plugins\Roles\Roles;
use Tirian\Plugins\S3\S3;
use Tirian\Plugins\Session\Session;
use Tirian\Plugins\Translations\Translations;
use Tirian\Plugins\WeblateConnector\WeblateConnector;
use Tirian\Routing;

// shared by public/index.php and harmony
$app = new App();
$app->Enable(Session::class);
$app->Enable(Roles::class);
$app->Enable(OauthLogin::class, [
    'provider' => 'osu',
    'on_login' => [Users::class, 'OnLogin'],
]);
$app->Enable(Admin::class, [
    'provider' => AdminAccess::class,
]);
$app->Enable(ErrorCollector::class);
$app->Enable(CycloneAnalytics::class, [
    'provider' => Analytics::class,
]);
$app->Enable(Deploy::class);
$app->Enable(Translations::class, [
    'languages' => require __DIR__ . '/app/Languages.php',
]);
$app->Enable(WeblateConnector::class, [
    'provider' => Weblate::class,
    'project' => 'osekai-inex',
    'name' => 'Osekai',
    'colour' => '#3d63c2',
    'texts' => ['linkText' => 'Your translations will be credited to your osu! account on Osekai.'],
    'database_component' => 'medal-solutions',
    'source' => 'https://github.com/Osekai/inex/blob/tirian/',
]);
if (AppConfig::Get("USE_MEMCACHE")) {
    $app->Enable(Memcache::class);
}
// the archive's uploads, renames and deletes, see app/Archive.php
if (AppConfig::Get("USE_S3")) {
    $app->Enable(S3::class);
}

// old addresses people still have bookmarked
Routing::AddRedirect("/home", "/");
Routing::AddRedirect("/translate", "/tirian/translate");

return $app;
