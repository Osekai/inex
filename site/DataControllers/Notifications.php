<?php

namespace Site\DataControllers;

use App\Notifications as NotificationData;
use Tirian\API\API;
use Tirian\API\DataController;
use Tirian\API\Response;
use Tirian\Plugins\Session\Session;

// /api/notifications/...
class Notifications extends DataController
{
    #[API(route: ['requireLogin'])]
    function List()
    {
        $offset = max(0, (int)($_POST["offset"] ?? 0));
        return new Response(true, "ok", NotificationData::Get(Session::UserID(), $offset));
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
        NotificationData::SetRead(Session::UserID(), $ids);
        return new Response(true, "ok");
    }

    static function ScrubUser($userId)
    {
        NotificationData::ScrubUser($userId);
    }
}
