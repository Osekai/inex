<?php

namespace Site\DataControllers;

use App\Comments as CommentData;
use App\Targets;
use Tirian\API\API;
use Tirian\API\DataController;
use Tirian\API\Response;
use Tirian\Plugins\Session\Session;

// /api/comments/...
class Comments extends DataController
{
    #[API(path: '{table}/{id}/get')]
    function Get($table, $id)
    {
        if (!in_array($table, Targets::COMMENTS, true) || !Targets::Exists($table, $id)) {
            return new Response(false, "invalid_id");
        }
        $parent = null;
        if (isset($_POST["ParentID"])) {
            $parent = (int)$_POST["ParentID"];
        }
        return new Response(true, "ok", CommentData::Get($table, (int)$id, $parent));
    }

    #[API(path: '{table}/{id}/send', route: ['requireLogin', 'sameOrigin', 'csrf', 'permission' => ['comments.submit', 'unlessBlocked'], 'rateLimit' => [20, 60]])]
    function Send($table, $id)
    {
        $parent = null;
        if (isset($_POST["replyingTo"])) {
            $parent = (int)$_POST["replyingTo"];
        }
        return CommentData::Post($table, $id, $_POST["content"] ?? "", $parent);
    }

    #[API(path: '{id}/delete', route: ['requireLogin', 'sameOrigin', 'csrf'])]
    function Delete($id)
    {
        $comment = CommentData::GetOne((int)$id);
        if ($comment === null || $comment["User_ID"] !== Session::UserID()) {
            return Response::UserError("Not your comment, silly");
        }
        CommentData::Delete((int)$id);
        return new Response(true, "ok");
    }

    #[API(path: '{id}/admindelete', route: ['permission' => ['comments.delete.any'], 'sameOrigin', 'csrf'])]
    function AdminDelete($id)
    {
        CommentData::Delete((int)$id);
        return new Response(true, "ok");
    }

    #[API(path: '{id}/pin', route: ['permission' => ['comments.pin'], 'sameOrigin', 'csrf'])]
    function Pin($id)
    {
        CommentData::TogglePin((int)$id);
        return new Response(true, "ok");
    }

    #[API(path: '{id}/report', route: ['requireLogin', 'sameOrigin', 'csrf', 'rateLimit' => [10, 600]])]
    function Report($id)
    {
        return CommentData::Report((int)$id, $_POST["reason"] ?? "");
    }

    static function ScrubUser($userId)
    {
        CommentData::ScrubUser($userId);
    }
}
