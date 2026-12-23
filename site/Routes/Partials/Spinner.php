<?php

// D2.Loader copies it too, from the template in the Base layout
return function ($small = false) {
    $spokes = 10;
    $class = "spinner";
    if ($small) {
        $class .= " spinner-small";
    }
    ?>
    <svg viewBox="0 0 50 50" class="<?= $class ?>">
        <g>
            <?php for ($i = 0; $i < $spokes; $i++) { ?>
                <rect class="spoke" x="23" y="2" width="3" height="12" rx="2" transform="rotate(<?= $i * 360 / $spokes ?> 25 25)"
                      style="animation-delay: <?= round(($i + 1) / $spokes * 0.9 - 0.9, 4) ?>s"/>
            <?php } ?>
        </g>
    </svg>
    <?php
};
