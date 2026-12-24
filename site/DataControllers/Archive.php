<?php

namespace Site\DataControllers;

use App\Archive as ArchiveData;
use App\Archive\Featured;
use App\Archive\Mirrors;
use App\Archive\Screenshots;
use App\Archive\Submissions;
use App\Archive\Versions;
use Tirian\API\API;
use Tirian\API\DataController;

// /api/archive/..., the ones with cors are used by other sites
class Archive extends DataController
{
    const LOGGED_IN = ['requireLogin', 'sameOrigin', 'csrf'];

    #[API(method: 'GET', path: 'all', route: ['cors' => ['*']])]
    function GetAll()
    {
        return ArchiveData::GetAll();
    }

    #[API(method: 'GET', path: 'groups', route: ['cors' => ['*']])]
    function GetGroups()
    {
        return ArchiveData::GetGroups();
    }

    #[API(method: 'GET', path: 'screenshots/gamescreens')]
    function GameScreens()
    {
        return Screenshots::GameScreens();
    }

    #[API(method: 'GET', path: 'admin/featured', route: ['permission' => ['archive.admin.featured']])]
    function AllFeatured()
    {
        return Featured::GetAll();
    }

    #[API(path: 'admin/featured/create', route: ['permission' => ['archive.admin.featured'], 'sameOrigin', 'csrf'])]
    function CreateFeatured()
    {
        return Featured::Create($_POST['version'] ?? '', $_POST['description'] ?? '', $_POST['end_date'] ?? '');
    }

    #[API(path: 'admin/featured/{id}/delete', route: ['permission' => ['archive.admin.featured'], 'sameOrigin', 'csrf'])]
    function DeleteFeatured($id)
    {
        return Featured::Delete($id);
    }

    #[API(method: 'GET', path: 'admin/submissions', route: ['permission' => ['archive.admin.submissions']])]
    function AllSubmissions()
    {
        return Submissions::GetAll();
    }

    #[API(path: 'admin/submissions/{id}/status', route: ['permission' => ['archive.admin.submissions'], 'sameOrigin', 'csrf'])]
    function SubmissionStatus($id)
    {
        return Submissions::SetStatus($id, $_POST['status'] ?? '');
    }

    #[API(path: 'submit', route: ['requireLogin', 'sameOrigin', 'csrf', 'permission' => ['archive.submit', 'unlessBlocked']])]
    function Submit()
    {
        return Submissions::Submit($_POST['title'] ?? '', $_POST['description'] ?? '', $_POST['link'] ?? '');
    }

    #[API(path: 'create', route: ['permission' => ['archive.admin.version.create'], 'sameOrigin', 'csrf'])]
    function Create()
    {
        return Versions::Create($_POST);
    }

    #[API(path: 'screenshots/{id}/edit', route: ['permission' => ['archive.admin.version.screenshots'], 'sameOrigin', 'csrf'])]
    function EditScreenshot($id)
    {
        return Screenshots::Edit($id, $_POST['game_screen'] ?? '');
    }

    #[API(path: 'screenshots/{id}/delete', route: ['permission' => ['archive.admin.version.screenshots'], 'sameOrigin', 'csrf'])]
    function DeleteScreenshot($id)
    {
        return Screenshots::Remove($id);
    }

    #[API(path: 'mirrors/{id}/delete', route: ['permission' => ['archive.admin.version.edit'], 'sameOrigin', 'csrf'])]
    function DeleteMirror($id)
    {
        return Mirrors::Remove($id);
    }

    #[API(path: '{id}/edit', route: ['permission' => ['archive.admin.version.edit'], 'sameOrigin', 'csrf'])]
    function Edit($id)
    {
        return Versions::Edit($id, $_POST);
    }

    // which sections they can change is checked in there
    #[API(path: '{id}/save', route: self::LOGGED_IN)]
    function Save($id)
    {
        return Versions::Save($id, json_decode($_POST['changes'] ?? '', true));
    }

    #[API(path: '{id}/changelog', route: ['permission' => ['archive.admin.version.edit'], 'sameOrigin', 'csrf'])]
    function Changelog($id)
    {
        return Versions::Changelog($id, $_POST);
    }

    #[API(path: '{id}/upload/start', route: ['permission' => ['archive.admin.version.upload'], 'sameOrigin', 'csrf'])]
    function StartUpload($id)
    {
        return Versions::StartUpload($id, $_POST['name'] ?? null);
    }

    #[API(path: '{id}/upload/finish', route: ['permission' => ['archive.admin.version.upload'], 'sameOrigin', 'csrf'])]
    function FinishUpload($id)
    {
        return Versions::FinishUpload($id);
    }

    #[API(path: '{id}/publish', route: ['permission' => ['archive.admin.version.publish'], 'sameOrigin', 'csrf'])]
    function Publish($id)
    {
        return Versions::Publish($id, $_POST['published'] ?? 0);
    }

    #[API(path: '{id}/delete', route: ['permission' => ['archive.admin.version.delete'], 'sameOrigin', 'csrf'])]
    function Delete($id)
    {
        return Versions::Delete($id);
    }

    #[API(path: '{id}/screenshots/add', route: ['permission' => ['archive.admin.version.screenshots'], 'sameOrigin', 'csrf'])]
    function AddScreenshot($id)
    {
        return Screenshots::Add($id, $_FILES['file'] ?? null, $_POST['game_screen'] ?? '');
    }

    #[API(path: '{id}/screenshots/reorder', route: ['permission' => ['archive.admin.version.screenshots'], 'sameOrigin', 'csrf'])]
    function ReorderScreenshots($id)
    {
        return Screenshots::Reorder($id, json_decode($_POST['ids'] ?? '', true));
    }

    #[API(path: '{id}/mirrors/add', route: ['permission' => ['archive.admin.version.edit'], 'sameOrigin', 'csrf'])]
    function AddMirror($id)
    {
        return Mirrors::Add($id, $_POST['name'] ?? '', $_POST['url'] ?? '');
    }

    // anyone, it's only a counter
    #[API(path: '{id}/record/{type}', route: ['sameOrigin', 'rateLimit' => [60, 60]])]
    function Record($id, $type)
    {
        return ArchiveData::Record($id, $type);
    }

    #[API(method: 'GET', path: '{id}', route: ['cors' => ['*']])]
    function Get($id)
    {
        return ArchiveData::Get($id);
    }

    static function ScrubUser($userId)
    {
        Submissions::ScrubUser($userId);
        Featured::ScrubUser($userId);
        Versions::ScrubUser($userId);
    }
}
