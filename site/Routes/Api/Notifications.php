<?php

namespace Site\Routes\Api;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;
use Tirian\API\Response;
use Tirian\Plugins\Session\Session;

// /api/notifications/...
class Notifications extends ApiRoutes
{
    #[API(route: ['requireLogin'])]
    function List()
    {
        $offset = max(0, (int)($_POST["offset"] ?? 0));
        return DataControllers\Notifications::GetFor(Session::UserID(), $offset);
    }

    #[API(path: 'readall', route: ['requireLogin', 'sameOrigin', 'csrf'])]
    function ReadAll()
    {
        $items = json_decode($_POST["items"] ?? "[]", true);
        $ids = [];
        if (is_array($items)) {
            foreach ($items as $item) {
                if (isset($item["ID"])) {
                    $ids[] = (int)$item["ID"];
                }
            }
        }
        DataControllers\Notifications::SetRead(Session::UserID(), $ids);
        return new Response(true, "ok");
    }
}
