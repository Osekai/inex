<?php

use Tirian\Frontend\Markdown;
use Tirian\Frontend\View;

View::Layout("Base");
?>
<div class="page-container-inner">
    <div class="markdown dark">
        <?= Markdown::Parse(file_get_contents(__DIR__ . "/../../Text/guidelines.md"), false, true) ?>
    </div>
</div>

<div class="footer">
    <div class="center">
        <?php View::Partial("Footer"); ?>
    </div>
</div>
