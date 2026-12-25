<?php

use Site\DataControllers\Profiles\Banners;
use Tirian\Routing;

$result = Banners::RenderPreview(Routing::$arguments["key"]);
// errors come back as plain strings
echo is_array($result) ? $result['html'] : $result;
