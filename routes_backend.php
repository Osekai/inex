<?php
if (!isset($router)) die("Do not call this directly!");

use Ampra\IO;
use Data\Comments;
use Data\Medals\MedalsBeatmaps;
use Data\OsekaiUsers;
use Data\Post\Edit;
use Data\Post\Gallery;
use Data\Votes;
use Database\Connection;
use Database\Session;

if (!function_exists('json_validate')) {
    /**
     * Validates a JSON string.
     *
     * @param string $json The JSON string to validate.
     * @param int $depth Maximum depth. Must be greater than zero.
     * @param int $flags Bitmask of JSON decode options.
     * @return bool Returns true if the string is a valid JSON, otherwise false.
     */
    function json_validate($json, $depth = 512, $flags = 0)
    {
        if (!is_string($json)) {
            return false;
        }

        try {
            json_decode($json, false, $depth, $flags | JSON_THROW_ON_ERROR);
            return true;
        } catch (JsonException $e) {
            return false;
        }
    }
}

function StartAPI() {
    function api_error($errno, $errstr, $errfile, $errline)
    {
        $critical_errors = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR;

        if (!($errno & $critical_errors)) {
            return false;
        }

        $url = $_SERVER['REQUEST_URI'] ?? '';
        $method = $_SERVER['REQUEST_METHOD'] ?? '';

        IO::Send("/sysops/alert", [
            "title" => "Critical Error Detected in API",
            "description" =>
                "**errno:** `$errno`\n" .
                "**file:** `$errfile`\n" .
                "**line:** `$errline`\n" .
                "**request:** `$method $url`\n" .
                "**message**: ```$errstr```".
                "**time:** " . date('c')
        ]);

        ob_get_flush();
        echo (new \API\Response(-1, "Unknown Error", [
            "errno" => $errno,
            "errstr" => $errstr,
            "errfile" => $errfile,
            "errline" => $errline
        ]))->ReturnJson();
        exit;
    }

    function api_fatal()
    {
        $error = error_get_last();

        if ($error !== null) {
            $errno  = $error['type'];
            $errstr  = $error['message'];
            $errfile = $error['file'];
            $errline = $error['line'];

            $fatal_errors = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR;

            if ($errno & $fatal_errors) {
                $url    = $_SERVER['REQUEST_URI'] ?? '';
                $method = $_SERVER['REQUEST_METHOD'] ?? '';

                IO::Send("/sysops/alert", [
                    "title" => "Fatal Error Detected in API",
                    "description" =>
                        "**errno:** `$errno`\n" .
                        "**file:** `$errfile`\n" .
                        "**line:** `$errline`\n" .
                        "**request:** `$method $url`\n" .
                        "**message**: ```$errstr```" .
                        "**time:** " . date('c')
                ]);

                // discard partial output, then send clean JSON
                if (ob_get_level() > 0) ob_end_clean();

                header('Content-Type: application/json');
                echo (new \API\Response(-1, "Fatal Error", [
                    "errno"   => $errno,
                    "errstr"  => $errstr,
                    "errfile" => $errfile,
                    "errline" => $errline
                ]))->ReturnJson();
            }
        }
    }


    register_shutdown_function("api_fatal");
    set_error_handler('api_error');
}
// lets other sites call read-only endpoints from the frontend
// no credentials, so cross-origin requests are always logged out
function PublicAPI() {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Max-Age: 86400');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

$path = $_SERVER['REQUEST_URI'];
if (str_starts_with($path, "/api/")) StartAPI();

$router->post("/api/usersettings/set", function () {
    if (!checkPermRequirement("account.edit"))
        return;
    if (requireLogin()) {
        $value = $_POST['value'];
        if (json_validate($value)) $value = json_decode($value, true);
        echo Data\Settings::ApiSet($_POST['key'], $value)->ReturnJson();
    }
});


/// =====================
/// Medals
/// =====================

$router->all("/api/medals/get_all", function () {
    PublicAPI();
    echo \Data\Medals::GetAll()->ReturnJson();
});
$router->all("/api/medals/suggestions", function () {
    echo \Data\Medals::Suggestions()->ReturnJson();
});
$router->all("/api/medals/([^/]+)/save", function ($id) {
    if (!requireLogin()) return;
    if (!OsekaiUsers::HasPermission("medal.edit", false)) {
        echo "no perms";
        exit;
    }
    echo \Data\Medals::Save($id, $_REQUEST)->ReturnJson();
});
$router->all("/api/medals/user/([^/]+)", function ($id) {
    PublicAPI();
    echo \Data\Medals::GetUserMedals($id)->ReturnJson();
});
$router->all("/api/medals/([^/]+)/extra", function ($id) {
    PublicAPI();
    echo \Data\Medals::GetExtraData($id)->ReturnJson();
});
$router->all("/api/medals/([^/]+)/extra/owners", function ($id) {
    PublicAPI();
    echo \Data\Medals::GetMedalOwners($id, $_REQUEST['page'])->ReturnJson();
});
/// =====================
/// Medals Beatmaps
/// =====================

$router->all("/api/medals/beatmaps/([^/]+)/delete", function ($id) {
    if (!requireLogin()) return;
    echo MedalsBeatmaps::Delete($id)->ReturnJson();
});
$router->all("/api/medals/beatmaps/([^/]+)/admindelete", function ($id) {
    if (!requireLogin()) return;
    echo MedalsBeatmaps::AdminDelete($id)->ReturnJson();
});
$router->all("/api/medals/([^/]+)/beatmaps", function ($id) {
    PublicAPI();
    echo MedalsBeatmaps::GetBeatmaps($id)->ReturnJson();
});
$router->all("/api/medals/beatmaps/([^/]+)/report", function ($id) {
    echo MedalsBeatmaps::ReportBeatmap($id, $_POST)->ReturnJson();
});
$router->all("/api/medals/([^/]+)/packs", function ($id) {
    PublicAPI();
    echo MedalsBeatmaps::GetPacks($id)->ReturnJson();
});
$router->all("/api/medals/([^/]+)/beatmap/add", function ($id) {
    if (!requireLogin()) return;
    echo MedalsBeatmaps::AddBeatmap($_POST['url'], $id, $_POST['note'])->ReturnJson();
});


/// =====================
/// Comments
/// =====================

$router->all("/api/comments/post", function ($id) {
    if (!requireLogin()) return;
    echo Comments::Post($_POST['id'], $_POST['table'], $_POST['text'])->ReturnJson();
});
$router->all("/api/comments/([^/]+)/report", function ($id) {
    echo Comments::Report($id, $_POST)->ReturnJson();
});
$router->all("/api/comments/([^/]+)/delete", function ($id) {
    if (!requireLogin()) return;
    echo Comments::Delete($id)->ReturnJson();
});
$router->all("/api/comments/([^/]+)/admindelete", function ($id) {
    if (!requireLogin()) return;
    echo Comments::AdminDelete($id)->ReturnJson();
});
$router->all("/api/comments/([^/]+)/pin", function ($id) {
    if (!requireLogin()) return;
    echo Comments::Pin($id)->ReturnJson();
});
$router->all("/api/comments/([^/]+)/([^/]+)/get", function ($ref, $section) {
    echo Data\Comments::Get($section, $ref, $_POST['ParentID'])->ReturnJson();
});
$router->all("/api/comments/([^/]+)/([^/]+)/send", function ($ref, $section) {
    if (!requireLogin()) return;
    $replyingTo = null;
    if (isset($_REQUEST['replyingTo'])) {
        $replyingTo = $_REQUEST['replyingTo'];
    }
    echo json_encode(Data\Comments::Post($section, $ref, $_REQUEST['content'], $replyingTo));
});


/// =====================
/// Voting
/// =====================

$router->all("/api/vote/([^/]+)/([^/]+)", function ($target, $id) {
    echo Votes::Vote($target, $id)->ReturnJson();
});


/// =====================
/// Badges
/// =====================

$router->all("/api/badges/get_all", function () {
    PublicAPI();
    echo \Data\Badges::GetAll()->ReturnJson();
});


/// =====================
/// Rankings
/// =====================

$router->all("/api/rankings/get", function () {
    PublicAPI();
    $type = $_REQUEST['type'] ?? '';
    $options = $_REQUEST['options'] ?? [];
    $offset = $_REQUEST['offset'] ?? 0;
    echo \Data\Rankings::GetRanking($type, $options, 50, $offset)->ReturnJson();
});
$router->all("/api/rankings/add", function () {
    echo \Data\Rankings::AddUser($_POST['id'])->ReturnJson();
});

/// =====================
/// Profiles
/// =====================

$router->all("/api/profiles/([^/]+)/banners/all", function ($id) {
    echo \Data\Profiles\Banners::GetUserBanners($id)->ReturnJson();
});
$router->all("/api/profiles/banners/themes", function () {
    echo \Data\Profiles\Banners::AllThemes()->ReturnJson();
});
$router->post("/api/profiles/banners/create", function () {
    echo \Data\Profiles\Banners::Create($_POST['theme'] ?? '')->ReturnJson();
});
$router->post("/api/profiles/banners/([^/]+)/save", function ($id) {
    echo \Data\Profiles\Banners::Save($id, json_decode($_POST['data'] ?? '', true))->ReturnJson();
});
$router->post("/api/profiles/banners/([^/]+)/delete", function ($id) {
    echo \Data\Profiles\Banners::Delete($id)->ReturnJson();
});
$router->all("/api/profiles/quick/([^/]+)", function ($id) {
    echo \Data\Profiles::GetSmall($id)->ReturnJson();
});
$router->all("/api/profiles/goals/types", function () {
    echo \Data\Profiles\Goals::TypesPublic()->ReturnJson();
});
$router->post("/api/profiles/goals/add", function () {
    echo \Data\Profiles\Goals::Add($_POST['type'] ?? '', $_POST['value'] ?? '', $_POST['gamemode'] ?? '')->ReturnJson();
});
$router->post("/api/profiles/goals/([^/]+)/delete", function ($id) {
    echo \Data\Profiles\Goals::Delete($id)->ReturnJson();
});
$router->get("/api/profiles/leaderboard", function () {
    PublicAPI();
    echo \Data\Profiles\Leaderboard::Get($_GET['mode'] ?? '', $_GET['type'] ?? 'pp')->ReturnJson();
});
$router->get("/api/profiles/search", function () {
    PublicAPI();
    echo \Data\Profiles\Search::Run($_GET['query'] ?? '')->ReturnJson();
});
$router->post("/api/profiles/visits/([^/]+)/record", function ($id) {
    echo \Data\Profiles\Visits::Record($id)->ReturnJson();
});
$router->get("/api/profiles/visits/most", function () {
    echo \Data\Profiles\Visits::MostVisited(10, $_GET['days'] ?? null)->ReturnJson();
});
$router->get("/api/profiles/visits/recent", function () {
    echo \Data\Profiles\Visits::RecentlyVisited(10)->ReturnJson();
});
$router->post("/api/profiles/bio", function () {
    echo \Data\Profiles\Bio::Set($_POST['bio'] ?? '')->ReturnJson();
});
$router->post("/api/profiles/favourite-medal", function () {
    echo \Data\Profiles\FavouriteMedal::Set($_POST['medal'] ?? '')->ReturnJson();
});
$router->post("/api/profiles/timeline/add", function () {
    echo \Data\Profiles\Timeline::Add($_POST['date'] ?? '', $_POST['note'] ?? '', $_POST['mode'] ?? '')->ReturnJson();
});
$router->post("/api/profiles/timeline/([^/]+)/edit", function ($id) {
    echo \Data\Profiles\Timeline::Edit($id, $_POST['date'] ?? '', $_POST['note'] ?? '')->ReturnJson();
});
$router->post("/api/profiles/timeline/([^/]+)/delete", function ($id) {
    echo \Data\Profiles\Timeline::Delete($id)->ReturnJson();
});
$router->all("/api/profiles/([^/]+)/([^/]+)", function ($id, $gamemode) {
    PublicAPI();
    echo \Data\Profiles::Get($id, $gamemode)->ReturnJson();
});
$router->all("/api/profiles/([^/]+)", function ($id) {
    PublicAPI();
    echo \Data\Profiles::Get($id, $_REQUEST['gamemode'])->ReturnJson();
});





/// =====================
/// Archive
/// =====================

$router->get("/api/archive/all", function () {
    PublicAPI();
    echo \Data\Archive::GetAll()->ReturnJson();
});
$router->get("/api/archive/groups", function () {
    PublicAPI();
    echo \Data\Archive::GetGroups()->ReturnJson();
});
$router->get("/api/archive/screenshots/gamescreens", function () {
    echo \Data\Archive\Screenshots::GameScreens()->ReturnJson();
});
$router->get("/api/archive/admin/legacy", function () {
    echo \Data\Archive\Migrate::GetLegacy()->ReturnJson();
});
$router->post("/api/archive/admin/migrate/([^/]+)", function ($id) {
    echo \Data\Archive\Migrate::Migrate($id)->ReturnJson();
});
$router->get("/api/archive/admin/featured", function () {
    echo \Data\Archive\Featured::GetAll()->ReturnJson();
});
$router->post("/api/archive/admin/featured/create", function () {
    echo \Data\Archive\Featured::Create($_POST['version'] ?? '', $_POST['description'] ?? '', $_POST['end_date'] ?? '')->ReturnJson();
});
$router->post("/api/archive/admin/featured/([^/]+)/delete", function ($id) {
    echo \Data\Archive\Featured::Delete($id)->ReturnJson();
});
$router->get("/api/archive/admin/submissions", function () {
    echo \Data\Archive\Submissions::GetAll()->ReturnJson();
});
$router->post("/api/archive/admin/submissions/([^/]+)/status", function ($id) {
    echo \Data\Archive\Submissions::SetStatus($id, $_POST['status'] ?? '')->ReturnJson();
});
$router->get("/api/admin/donations", function () {
    echo \Data\Home\Donations::GetAll()->ReturnJson();
});
$router->get("/api/admin/donations/lookup/([^/]+)", function ($id) {
    echo \Data\Home\Donations::Lookup($id)->ReturnJson();
});
$router->post("/api/admin/donations/create", function () {
    echo \Data\Home\Donations::Create($_POST['user_id'] ?? '', $_POST['amount'] ?? '', $_POST['currency'] ?? '', $_POST['date'] ?? '', $_POST['name_fallback'] ?? '', $_POST['note'] ?? '')->ReturnJson();
});
$router->post("/api/admin/donations/([^/]+)/delete", function ($id) {
    echo \Data\Home\Donations::Delete($id)->ReturnJson();
});
$router->post("/api/archive/submit", function () {
    echo \Data\Archive\Submissions::Submit($_POST['title'] ?? '', $_POST['description'] ?? '', $_POST['link'] ?? '')->ReturnJson();
});
$router->post("/api/archive/create", function () {
    echo \Data\Archive\Versions::Create($_POST)->ReturnJson();
});
$router->post("/api/archive/screenshots/([^/]+)/edit", function ($id) {
    echo \Data\Archive\Screenshots::Edit($id, $_POST['game_screen'] ?? '')->ReturnJson();
});
$router->post("/api/archive/screenshots/([^/]+)/delete", function ($id) {
    echo \Data\Archive\Screenshots::Remove($id)->ReturnJson();
});
$router->post("/api/archive/mirrors/([^/]+)/delete", function ($id) {
    echo \Data\Archive\Mirrors::Remove($id)->ReturnJson();
});
$router->post("/api/archive/([^/]+)/edit", function ($id) {
    echo \Data\Archive\Versions::Edit($id, $_POST)->ReturnJson();
});
$router->post("/api/archive/([^/]+)/save", function ($id) {
    echo \Data\Archive\Versions::Save($id, json_decode($_POST['changes'] ?? '', true))->ReturnJson();
});
$router->post("/api/archive/([^/]+)/changelog", function ($id) {
    echo \Data\Archive\Versions::Changelog($id, $_POST)->ReturnJson();
});
$router->post("/api/archive/([^/]+)/upload/start", function ($id) {
    echo \Data\Archive\Versions::StartUpload($id, $_POST['name'] ?? null)->ReturnJson();
});
$router->post("/api/archive/([^/]+)/upload/finish", function ($id) {
    echo \Data\Archive\Versions::FinishUpload($id)->ReturnJson();
});
$router->post("/api/archive/([^/]+)/publish", function ($id) {
    echo \Data\Archive\Versions::Publish($id, $_POST['published'] ?? 0)->ReturnJson();
});
$router->post("/api/archive/([^/]+)/delete", function ($id) {
    echo \Data\Archive\Versions::Delete($id)->ReturnJson();
});
$router->post("/api/archive/([^/]+)/screenshots/add", function ($id) {
    echo \Data\Archive\Screenshots::Add($id, $_FILES['file'] ?? null, $_POST['game_screen'] ?? '')->ReturnJson();
});
$router->post("/api/archive/([^/]+)/screenshots/reorder", function ($id) {
    echo \Data\Archive\Screenshots::Reorder($id, json_decode($_POST['ids'] ?? '', true))->ReturnJson();
});
$router->post("/api/archive/([^/]+)/mirrors/add", function ($id) {
    echo \Data\Archive\Mirrors::Add($id, $_POST['name'] ?? '', $_POST['url'] ?? '')->ReturnJson();
});
$router->post("/api/archive/([^/]+)/record/([^/]+)", function ($id, $type) {
    echo \Data\Archive::Record($id, $type)->ReturnJson();
});
$router->get("/api/archive/([^/]+)", function ($id) {
    PublicAPI();
    echo \Data\Archive::Get($id)->ReturnJson();
});

$router->all("/api/notifications", function () {
    echo Data\Notifications\Utils::Get(50, $_POST['offset'])->ReturnJson();
});

$router->all("/api/notifications/readall", function () {
    Data\Notifications\Utils::SetRead(json_decode($_POST['items']));
});

/// =====================
/// Translate
/// =====================

$router->post("/api/translate/seen", function () {
    echo \Localization\Translate::RecordSeen($_POST['path'] ?? null, $_POST['ids'] ?? null)->ReturnJson();
});

// linking weblate accounts, info and confirm get called by the weblate bridge from weblate.untone.uk
$router->post("/api/translate/link/start", function () {
    echo \Localization\WeblateLinks::Start()->ReturnJson();
});
$router->post("/api/translate/link/unlink", function () {
    echo \Localization\WeblateLinks::Unlink()->ReturnJson();
});
$router->all("/api/translate/link/info", function () {
    PublicAPI();
    echo \Localization\WeblateLinks::Info($_REQUEST['code'] ?? null)->ReturnJson();
});
$router->all("/api/translate/link/confirm", function () {
    PublicAPI();
    echo \Localization\WeblateLinks::Confirm($_POST['code'] ?? null, $_POST['token'] ?? null, $_POST['username'] ?? null)->ReturnJson();
});


/// ======================
/// Error Reporting
/// ======================
///

$router->post("/api/js_error", function () {
    $msg = $_REQUEST['message'] ?? '';
    $url = $_REQUEST['url'] ?? '';
    $line = $_REQUEST['line'] ?? '';
    $col = $_REQUEST['col'] ?? '';
    $stack = $_REQUEST['stack'] ?? '';
    $href = $_REQUEST['href'] ?? '';
    $path = $_REQUEST['path'] ?? '';
    $search = $_REQUEST['search'] ?? '';
    $hash = $_REQUEST['hash'] ?? '';
    $referrer = $_REQUEST['referrer'] ?? '';
    $userAgent = $_REQUEST['userAgent'] ?? '';
    $platform = $_REQUEST['platform'] ?? '';
    $lang = $_REQUEST['lang'] ?? '';
    $time = $_REQUEST['time'] ?? date('c');

    IO::Send("/sysops/alert", [
        "title" => "⚠️ FRONTEND Error Detected by " . Session::UserData()['id'],
        "description" => implode("\n", [
            "# **Page Info**",
            "href: `$href`",
            "path: `$path`",
            "search: `$search `",
            "hash: `$hash `",
            "referrer: `$referrer`",
            "",
            "# **Error Details**",
            "url: `$url`",
            "line: `$line`, col: `$col`",
            "message:\n```$msg```",
            $stack ? "stack:\n```$stack```" : "",
            "",
            "# **Client Info**",
            "userAgent: `$userAgent`",
            "platform: `$platform`",
            "lang: `$lang`",
            "time: $time"
        ])
    ]);
});

$router->post("/api/feedback/bug", function () {
    // https://github.com/anthera-art/web/blob/main/routing/backend.php#L946
    if(!Session::LoggedIn()) return;
    $nullableFloat = fn($key) => isset($_POST[$key]) && $_POST[$key] !== '' ? (float)$_POST[$key] : null;
    $nullableInt = fn($key) => isset($_POST[$key]) && $_POST[$key] !== '' ? (int)$_POST[$key] : null;
    $nullableBool = fn($key) => isset($_POST[$key]) && $_POST[$key] !== '' ? filter_var($_POST[$key], FILTER_VALIDATE_BOOLEAN) : null;
    $str = fn($key, $default = '') => trim($_POST[$key] ?? $default);

    // TODO: we probably shouldn't send *all* of this, lol - bit too much info for osekai (fine for anthera)
    $item = [
        "UserAgent" => $_SERVER['HTTP_USER_AGENT'] ?? $str('userAgent'),
        "Url" => $str('url'),
        "Referrer" => $str('referrer'),
        "Viewport" => $str('viewport'),
        "Screen" => $str('screen'),
        "DevicePixelRatio" => $nullableFloat('devicePixelRatio'),
        "ColorDepth" => $nullableInt('colorDepth'),
        "Language" => $str('language'),
        "Timezone" => $str('timezone'),
        "Memory" => $nullableFloat('memory'),
        "Cores" => $nullableInt('cores'),
        "Online" => $nullableBool('online'),
        "Problem" => $str('problem'),
        "Reproduce" => $str('reproduce'),
        "Expected" => $str('expected'),
        "Priority" => $str('priority', 'medium'),
        "Type" => $str('type', 'unknown'),
        "TypeReadable" => $str('readableType', $str('type', 'unknown')),
        "Timestamp" => date('c'),
        "UserTimestamp" => $str('timestamp'),
        "Secret" => md5(str_replace('-', '', bin2hex(openssl_random_pseudo_bytes(16)))),
        "Creator" => Session::UserData()['id']
    ];
    print_r($_FILES);

    Connection::insert("UserFeedback_Bug", $item);

    $item["UserData"] = [
        "id" => Session::UserData()['id'],
        "username" => Session::UserData()['username'],
    ];

    IO::Send("/feedback/bug", $item);
});

$router->post("/api/feedback/feedback", function () {
    // https://github.com/anthera-art/web/blob/main/routing/backend.php#L986
    if(!Session::LoggedIn()) return;
    $str = fn($key, $default = '') => trim($_POST[$key] ?? $default);
    $nullableFloat = fn($key) => isset($_POST[$key]) && $_POST[$key] !== '' ? (float)$_POST[$key] : null;

    $item = [
        "Feedback" => $str('feedback'),
        "Rating" => $nullableFloat('rating'),
        "Priority" => $str('priority', 'medium'),
        "Type" => $str('type', 'unknown'),
        "TypeReadable" => $str('readableType', $str('type', 'unknown')),
        "Timestamp" => date('c'),
        "UserTimestamp" => $str('timestamp'),
        "Secret" => md5(str_replace('-', '', bin2hex(openssl_random_pseudo_bytes(16)))),
        "Creator" => Session::UserData()['id']
    ];

    Connection::insert("UserFeedback_Feedback", $item);

    $item["UserData"] = [
        "id" => Session::UserData()['id'],
        "username" => Session::UserData()['username'],
    ];

    IO::Send("/feedback/feedback", $item);
});