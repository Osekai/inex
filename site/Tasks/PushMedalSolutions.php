<?php

namespace Site\Tasks;

use Site\DataControllers\Medals;
use Tirian\Plugins\WeblateConnector\Sources;
use Tirian\Plugins\WeblateConnector\WeblateConnector;
use Tirian\Task;

// prod only (WEBLATE_PUSH_SOURCES), Tirian.UpdateTranslations brings the translations back
class PushMedalSolutions extends Task
{
    public $frequency = 3600;

    function Run()
    {
        // medal solutions live in their own component, the folder is the one site/DataControllers/Medals.php looks them up in
        $this->Log(Sources::Push(WeblateConnector::DatabaseComponent(), "medal-solutions", [Medals::class, "SolutionStrings"]));
    }
}
