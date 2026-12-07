<?php

namespace Tasks\Tasks;

use Localization\Translators;
use Tasks\Task;

// translator credits for the homepage
class SyncTranslators extends Task
{
    public $frequency = 86400;

    public function Run(): void
    {
        $this->Log("synced " . Translators::Sync() . " weblate changes");
    }
}
