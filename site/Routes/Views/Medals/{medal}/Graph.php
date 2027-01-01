<?php

use Site\DataControllers\Medals;
use Tirian\Frontend\Assets;
use Tirian\Frontend\View;
use Tirian\Routing;

// Imagepier takes a picture of this one
$id = Routing::$arguments["medal"];
if (!ctype_digit($id)) {
    return 404;
}
$medal = Medals::Get($id);
if (!$medal->success) {
    return 404;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Medal Adoption</title>
    <meta name="robots" content="noindex">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <?php
    View::PageData("adoption", Medals::Adoption((int)$id));
    View::PageData("achieved-by", (int)$medal->content["Count_Achieved_By"]);
    echo Assets::SiteEntryTags("medal-graph");
    ?>
</head>
<body>
<div id="graph"></div>
</body>
</html>
