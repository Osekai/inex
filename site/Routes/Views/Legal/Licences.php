<?php

use Tirian\Frontend\Embed;
use Tirian\Frontend\Licences;
use Tirian\Frontend\View;

View::Layout("Base");

Embed::SetTitle("Osekai • " . trText("Licences"));
Embed::SetDescription(trText("The open source software Osekai is built with"));

// copied into the js without a package, so nothing finds it
$copiedIn = [
    [
        "name" => "unicornStudio",
        "licenseName" => null,
        "licenseText" => "(license text not found)",
        "url" => "https://www.unicorn.studio",
        "dependencies" => [],
    ],
];
?>
<div class="page-container-inner">
    <div class="markdown dark">
        <h1><?= tr("Licences") ?></h1>
        <p><?= tr("Osekai is built on top of a lot of open source software. Thank you to everyone who works on these!") ?></p>
    </div>

    <div class="licences">
        <?php
        Licences::Render(Licences::Frontend());
        Licences::Render($copiedIn);
        Licences::Render(Licences::Backend());
        ?>
    </div>
</div>

<div class="page-padder"></div>

<div class="footer">
    <div class="center">
        <?php View::Partial("Footer"); ?>
    </div>
</div>
