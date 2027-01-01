<?php

use Site\DataControllers\Medals;
use Tirian\Plugins\Memcache\Memcache;
use Tirian\Routing;
use Tirian\Services;

$id = Routing::$arguments["medal"];
if (!ctype_digit($id) || !Medals::Get($id)->success) {
    return 404;
}
$id = (int)$id;

$image = Memcache::Layer("medal_graph_" . $id, function () use ($id) {
    $answer = Services::Ask("Imagepier", "medal/graph", ["ID" => $id], 30);
    if (!is_string($answer)) {
        return null;
    }
    $image = base64_decode($answer);
    if (!str_starts_with($image, "\x89PNG")) {
        return null;
    }
    return $image;
}, 604800);
if ($image === null) {
    return 503;
}

header("Content-Type: image/png");
header("Cache-Control: public, max-age=604800");
echo $image;
