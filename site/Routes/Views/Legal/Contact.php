<?php

use Tirian\Frontend\View;

View::Layout("Base");
?>
<div class="page-container-inner">

    <div class="markdown dark">
        <h1><?= tr("Hi! Want to get in touch?") ?></h1>
        <p><?= tr("The quickest way is to join the <0>Osekai Discord server</0> or contact me (Tanza) directly on Discord at @tanza3d!", null, null, ['<a href="https://discord.gg/Rj3AYEkJj4">']) ?></p>
        <p><?= tr("Alternatively, you can shoot me a mail at archie@untone.uk") ?></p>
    </div>
</div>

<div class="page-padder"></div>

<div class="footer">
    <div class="center">
        <?php View::Partial("Footer"); ?>
    </div>
</div>
