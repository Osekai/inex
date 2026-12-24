<?php

namespace Site\DataControllers;

use App\MedalBeatmaps;
use App\Medals as MedalData;
use Tirian\API\API;
use Tirian\API\DataController;
use Tirian\API\Response;
use Tirian\Plugins\Session\Session;

// /api/medals/..., the ones with cors are used by other sites
class Medals extends DataController
{
    const LOGGED_IN = ['requireLogin', 'sameOrigin', 'csrf'];

    #[API(method: 'GET|POST', path: 'get_all', route: ['cors' => ['*']])]
    function GetAll()
    {
        return new Response(true, "Success", MedalData::All());
    }

    #[API(method: 'GET|POST', path: 'user/{id}', route: ['cors' => ['*']])]
    function OfUser($id)
    {
        return MedalData::OfUser((int)$id);
    }

    #[API(path: 'suggestions')]
    function Suggestions()
    {
        if (!Session::LoggedIn()) {
            return new Response(false, "Log in to get medal recommendations!");
        }
        return MedalData::Suggestions(Session::UserID());
    }

    #[API(path: '{id}/save', route: ['permission' => ['medal.edit'], 'sameOrigin', 'csrf'])]
    function Save($id)
    {
        return MedalData::Save((int)$id, $_POST);
    }

    #[API(method: 'GET|POST', path: '{id}/extra', route: ['cors' => ['*']])]
    function Extra($id)
    {
        return new Response(true, "Success", [
            "Graphs" => ["Adoption" => MedalData::Adoption((int)$id)],
            "Owners" => MedalData::Owners((int)$id),
        ]);
    }

    #[API(method: 'GET|POST', path: '{id}/extra/owners', route: ['cors' => ['*']])]
    function Owners($id)
    {
        return new Response(true, "Success", MedalData::Owners((int)$id, (int)($_REQUEST["page"] ?? 0)));
    }

    #[API(method: 'GET|POST', path: '{id}/beatmaps', route: ['cors' => ['*']])]
    function Beatmaps($id)
    {
        return new Response(true, "beatmaps", MedalBeatmaps::Get((int)$id));
    }

    #[API(method: 'GET|POST', path: '{id}/packs', route: ['cors' => ['*']])]
    function Packs($id)
    {
        return new Response(true, "packs", MedalBeatmaps::Packs((int)$id));
    }

    #[API(path: '{id}/beatmap/add', route: ['requireLogin', 'sameOrigin', 'csrf', 'permission' => ['beatmaps.submit', 'unlessBlocked']])]
    function AddBeatmap($id)
    {
        return MedalBeatmaps::Add((int)$id, $_POST["url"] ?? "", $_POST["note"] ?? "");
    }

    #[API(path: 'beatmaps/{id}/delete', route: self::LOGGED_IN)]
    function DeleteBeatmap($id)
    {
        $beatmap = MedalBeatmaps::GetOne((int)$id);
        if ($beatmap === null || $beatmap["Beatmap_Submitted_User_ID"] !== Session::UserID()) {
            return Response::UserError("Not your beatmap, silly");
        }
        MedalBeatmaps::Delete((int)$id);
        return new Response(true, "ok");
    }

    #[API(path: 'beatmaps/{id}/admindelete', route: ['permission' => ['medals.beatmaps.delete.any'], 'sameOrigin', 'csrf'])]
    function AdminDeleteBeatmap($id)
    {
        MedalBeatmaps::Delete((int)$id);
        return new Response(true, "ok");
    }

    #[API(path: 'beatmaps/{id}/report', route: ['requireLogin', 'sameOrigin', 'csrf', 'rateLimit' => [10, 600]])]
    function ReportBeatmap($id)
    {
        return MedalBeatmaps::Report((int)$id, $_POST["reason"] ?? "");
    }

    static function ScrubUser($userId)
    {
        MedalBeatmaps::ScrubUser($userId);
        MedalData::ScrubUser($userId);
    }
}
