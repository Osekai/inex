<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\AdminAccess;
use App\Auth;
use Site\AppConfig;
use Tirian\App;
use Tirian\Plugins\Admin\Admin;
use Tirian\Plugins\ErrorCollector\ErrorCollector;
use Tirian\Plugins\Memcache\Memcache;
use Tirian\Plugins\OauthLogin\OauthLogin;
use Tirian\Plugins\Roles\Roles;
use Tirian\Plugins\Session\Session;
use Tirian\Plugins\Translations\Translations;

// shared by public/index.php and harmony
$app = new App();
$app->Enable(Session::class);
$app->Enable(Roles::class);
$app->Enable(OauthLogin::class, [
    'provider' => 'osu',
    'on_login' => [Auth::class, 'OnLogin'],
]);
$app->Enable(Admin::class, [
    'provider' => AdminAccess::class,
]);
$app->Enable(ErrorCollector::class);
$app->Enable(Translations::class, [
    'languages' => require __DIR__ . '/app/Languages.php',
]);
if (AppConfig::Get("USE_MEMCACHE")) {
    $app->Enable(Memcache::class);
}

return $app;
