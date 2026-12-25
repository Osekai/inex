<?php

use Site\DataControllers\Profiles\Banners;
use Tirian\API\Response;
use Tirian\Routing;

$result = Banners::RenderBanner(Routing::$arguments["id"], $_GET['userCheck'] ?? null);
if($result instanceof Response && $result->success === false) {
    header("HTTP/1.1 404 Not Found");
    $notFound = Banners::RenderNotFound();
    echo is_array($notFound) ? $notFound['html'] : $notFound;
} else {
    echo $result['html'];
}
