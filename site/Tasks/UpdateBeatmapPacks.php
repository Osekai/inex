<?php

namespace Site\Tasks;

use App\BeatmapPacks;
use Tirian\Task;

class UpdateBeatmapPacks extends Task
{
    function Run()
    {
        BeatmapPacks::Fill(function ($line) {
            $this->Log($line);
        });
    }
}
