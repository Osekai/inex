<?php

namespace Site\DataControllers\Archive;

use Tirian\API\Response;
use Tirian\Data\DataController;
use Tirian\Database\Connection;

class Groups extends DataController
{
    public static function GetAll(): Response
    {
        $groups = Connection::execSimpleSelect("SELECT * FROM Archive_Groups ORDER BY `Order` ASC");
        return new Response(true, "Success", $groups);
    }
}
