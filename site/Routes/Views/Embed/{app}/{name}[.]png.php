<?php

use App\Image\Transform;
use Site\DataControllers\Badges;
use Site\DataControllers\Medals;
use Tirian\Plugins\Memcache\Memcache;
use Tirian\Routing;
use Tirian\Utils\Utils;

// discord crops small pictures to a square and stretches big ones, so these get empty space around them
$app = Routing::$arguments["app"];
$name = Routing::$arguments["name"];
if ($app !== "medals" && $app !== "badges" && $app !== "clubs") {
    return 404;
}

$image = Memcache::Layer("embed_image_" . $app . "_" . md5($name), function () use ($app, $name) {
    $picture = false;
    $width = 0;
    if ($app === "medals") {
        $medal = Medals::Get((int)$name);
        if (!$medal->success) {
            return null;
        }
        $file = Utils::GetRootPath() . "/public/assets/medals/web/" . str_replace(".png", "@2x.png", $medal->content["Link"]);
        if (file_exists($file)) {
            $picture = imagecreatefrompng($file);
        }
    } elseif ($app === "clubs") {
        $file = Utils::GetRootPath() . "/public/img/clubs/" . (int)$name . ".png";
        if (file_exists($file)) {
            $picture = imagecreatefrompng($file);
        }
    } else {
        $badge = Badges::Get($name);
        if (!$badge->success) {
            return null;
        }
        $url = $badge->content["Image_URL"];

        // not all of them have a 2x one
        foreach ([str_replace(".png", "@2x.png", $url) => 560, $url => 280] as $source => $sourceWidth) {
            $curl = curl_init($source);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_FAILONERROR, true);
            curl_setopt($curl, CURLOPT_TIMEOUT, 3);
            $data = curl_exec($curl);
            if ($data === false) continue;

            $picture = @imagecreatefromstring($data);
            $width = $sourceWidth;
            if ($picture !== false) break;
        }
    }
    if ($picture === false) {
        return null;
    }
    imagepalettetotruecolor($picture);

    $height = imagesy($picture);
    $x = 0;
    if ($app !== "badges") {
        $width = $height;
        $x = (int)(($width - imagesx($picture)) / 2);
    }
    $canvas = imagecreatetruecolor(max($width, imagesx($picture)), $height);
    imagealphablending($canvas, false);
    imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
    imagecopy($canvas, $picture, $x, 0, 0, 0, imagesx($picture), $height);
    return Transform::ImageToPng($canvas);
}, 604800);
if ($image === null) {
    return 404;
}

header("Content-Type: image/png");
header("Cache-Control: public, max-age=604800");
echo $image;
