<?php
// ported from anthera: php/Tasks/Tasks/UpdateTranslations.php

namespace Tasks\Tasks;

use Localization\MedalSolutions;
use Localization\Translations;
use Tasks\Task;

class UpdateTranslations extends Task
{
    public $frequency = 3600;

    public function Run(): void
    {
        $this->Log(Translations::Pull());

        foreach (Translations::Compile() as $locale => $count) {
            $this->Log("$locale: $count messages");
        }

        foreach (MedalSolutions::Compile() as $locale => $count) {
            $this->Log("$locale: $count medal solutions");
        }

        $this->Log("synced " . Translations::SyncUnits() . " weblate units");
    }
}
