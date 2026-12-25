<?php

namespace Site\Routes\Api\Medals;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;
use Tirian\API\Response;
use Tirian\Plugins\Session\Session;

class MedalBeatmaps extends ApiRoutes
{
    public static $path = "medals";

    const LOGGED_IN = ['requireLogin', 'sameOrigin', 'csrf'];

    #[API(method: 'GET|POST', path: '{id}/beatmaps', route: ['cors' => ['*']])]
    function Beatmaps($id)
    {
        return DataControllers\Medals\MedalBeatmaps::GetFor((int)$id);
    }

    #[API(path: '{id}/beatmap/add', route: ['requireLogin', 'sameOrigin', 'csrf', 'permission' => ['beatmaps.submit', 'unlessBlocked']])]
    function AddBeatmap($id)
    {
        return DataControllers\Medals\MedalBeatmaps::Create([
            "Medal_ID" => (int)$id,
            "URL" => $_POST["url"] ?? "",
            "Note" => $_POST["note"] ?? "",
        ]);
    }

    #[API(path: 'beatmaps/{id}/delete', route: self::LOGGED_IN)]
    function DeleteBeatmap($id)
    {
        $beatmap = DataControllers\Medals\MedalBeatmaps::Get((int)$id);
        if (!$beatmap->success || $beatmap->content["Beatmap_Submitted_User_ID"] !== Session::UserID()) {
            return Response::UserError("Not your beatmap, silly");
        }
        return DataControllers\Medals\MedalBeatmaps::SoftDelete((int)$id);
    }

    #[API(path: 'beatmaps/{id}/admindelete', route: ['permission' => ['medals.beatmaps.delete.any'], 'sameOrigin', 'csrf'])]
    function AdminDeleteBeatmap($id)
    {
        return DataControllers\Medals\MedalBeatmaps::SoftDelete((int)$id);
    }

    #[API(path: 'beatmaps/{id}/report', route: ['requireLogin', 'sameOrigin', 'csrf', 'rateLimit' => [10, 600]])]
    function ReportBeatmap($id)
    {
        return DataControllers\Medals\MedalBeatmaps::Report((int)$id, $_POST["reason"] ?? "");
    }
}
