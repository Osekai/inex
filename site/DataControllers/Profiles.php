<?php

namespace Site\DataControllers;

use App\Profiles as ProfileData;
use App\Profiles\Banners;
use App\Profiles\Timeline;
use App\Profiles\Goals;
use App\Profiles\Bio;
use App\Profiles\Leaderboard;
use App\Profiles\Search;
use App\Profiles\Visits;
use Tirian\API\API;
use Tirian\API\DataController;
use Tirian\API\Response;

// /api/profiles/...
// only one class can have this prefix, so each part of the profile page has its own marked section
class Profiles extends DataController
{
    // the card you get when hovering a link to someone
    #[API(method: 'GET|POST', path: 'quick/{id}')]
    function Quick($id)
    {
        return ProfileData::GetSmall($id);
    }

    #[API(method: 'GET', path: 'leaderboard', route: ['cors' => ['*']])]
    function Leaderboard()
    {
        return Leaderboard::Get($_GET['mode'] ?? '', $_GET['type'] ?? 'pp');
    }

    #[API(method: 'GET', path: 'search', route: ['cors' => ['*']])]
    function Search()
    {
        return Search::Run($_GET['query'] ?? '');
    }

    #[API(path: 'visits/{id}/record', route: ['sameOrigin', 'csrf'])]
    function RecordVisit($id)
    {
        return Visits::Record($id);
    }

    #[API(method: 'GET', path: 'visits/most')]
    function MostVisited()
    {
        return Visits::MostVisited(10, $_GET['days'] ?? null);
    }

    #[API(method: 'GET', path: 'visits/recent')]
    function RecentlyVisited()
    {
        return Visits::RecentlyVisited(10);
    }

    // ---- the profile itself ----

    // other sites use these two
    #[API(method: 'GET|POST', path: '{id}/{gamemode}', route: ['cors' => ['*']])]
    function Get($id, $gamemode)
    {
        return ProfileData::Get($id, $gamemode);
    }

    #[API(method: 'GET|POST', path: '{id}', route: ['cors' => ['*']])]
    function GetDefault($id)
    {
        return ProfileData::Get($id, $_REQUEST['gamemode'] ?? "");
    }

    // ---- profile tab: bio, timeline, goals ----

    #[API(method: 'GET|POST', path: 'goals/types')]
    function GoalTypes()
    {
        return Goals::TypesPublic();
    }

    #[API(path: 'goals/add', route: ['sameOrigin', 'csrf'])]
    function AddGoal()
    {
        return Goals::Add($_POST['type'] ?? '', $_POST['value'] ?? '', $_POST['gamemode'] ?? '');
    }

    #[API(path: 'goals/{id}/delete', route: ['sameOrigin', 'csrf'])]
    function DeleteGoal($id)
    {
        return Goals::Delete($id);
    }

    #[API(path: 'bio', route: ['sameOrigin', 'csrf'])]
    function SetBio()
    {
        return Bio::Set($_POST['bio'] ?? '');
    }

    #[API(path: 'timeline/add', route: ['sameOrigin', 'csrf'])]
    function AddTimeline()
    {
        return Timeline::Add($_POST['date'] ?? '', $_POST['note'] ?? '', $_POST['mode'] ?? '');
    }

    #[API(path: 'timeline/{id}/edit', route: ['sameOrigin', 'csrf'])]
    function EditTimeline($id)
    {
        return Timeline::Edit($id, $_POST['date'] ?? '', $_POST['note'] ?? '');
    }

    #[API(path: 'timeline/{id}/delete', route: ['sameOrigin', 'csrf'])]
    function DeleteTimeline($id)
    {
        return Timeline::Delete($id);
    }

    // ---- medals tab: favourite medal ----

    #[API(path: 'favourite-medal', route: ['sameOrigin', 'csrf'])]
    function SetFavouriteMedal()
    {
        return \App\Profiles\FavouriteMedal::Set($_POST['medal'] ?? '');
    }

    // ---- banners ----

    #[API(method: 'GET|POST', path: '{id}/banners/all')]
    function AllBanners($id)
    {
        return Banners::GetUserBanners($id);
    }

    #[API(method: 'GET|POST', path: 'banners/themes')]
    function BannerThemes()
    {
        return Banners::AllThemes();
    }

    #[API(path: 'banners/create', route: ['sameOrigin', 'csrf'])]
    function CreateBanner()
    {
        return Banners::Create($_POST['theme'] ?? '');
    }

    #[API(path: 'banners/{id}/save', route: ['sameOrigin', 'csrf'])]
    function SaveBanner($id)
    {
        return Banners::Save($id, json_decode($_POST['data'] ?? '', true));
    }

    #[API(path: 'banners/{id}/delete', route: ['sameOrigin', 'csrf'])]
    function DeleteBanner($id)
    {
        return Banners::Delete($id);
    }

    static function ScrubUser($userId)
    {
        ProfileData::ScrubUser($userId);
        Goals::ScrubUser($userId);
        Timeline::ScrubUser($userId);
        Banners::ScrubUser($userId);
        Visits::ScrubUser($userId);
    }
}
