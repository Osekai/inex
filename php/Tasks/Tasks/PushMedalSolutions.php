<?php

namespace Tasks\Tasks;

use Localization\MedalSolutions;
use Tasks\Task;

// prod only (WEBLATE_PUSH_SOURCES), UpdateTranslations brings the translations back
class PushMedalSolutions extends Task
{
    public $frequency = 3600;

    public function Run(): void
    {
        $this->Log(MedalSolutions::Push());
    }
}
