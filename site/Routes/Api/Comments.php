<?php

namespace Site\Routes\Api;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;
use Tirian\API\Response;
use Tirian\Plugins\Session\Session;

// /api/comments/...
class Comments extends ApiRoutes
{
    #[API(method: 'GET|POST', path: '{table}/{id}/get')]
    function Get($table, $id)
    {
        $parent = null;
        if (isset($_POST["ParentID"])) {
            $parent = (int)$_POST["ParentID"];
        }
        return DataControllers\Comments::GetFor($id, $table, $parent);
    }

    #[API(path: '{table}/{id}/send', route: ['requireLogin', 'sameOrigin', 'csrf', 'permission' => ['comments.submit', 'unlessBlocked'], 'rateLimit' => [20, 60]])]
    function Send($table, $id)
    {
        $parent = null;
        if (isset($_POST["replyingTo"])) {
            $parent = (int)$_POST["replyingTo"];
        }
        return DataControllers\Comments::Create([
            "Target_Table" => $table,
            "Target_ID" => $id,
            "Parent_Comment_ID" => $parent,
            "Text" => $_POST["content"] ?? "",
        ]);
    }

    #[API(path: '{id}/delete', route: ['requireLogin', 'sameOrigin', 'csrf'])]
    function Delete($id)
    {
        $comment = DataControllers\Comments::Get((int)$id);
        if (!$comment->success || $comment->content["User_ID"] !== Session::UserID()) {
            return Response::UserError("Not your comment, silly");
        }
        return DataControllers\Comments::SoftDelete((int)$id);
    }

    #[API(path: '{id}/admindelete', route: ['permission' => ['comments.delete.any'], 'sameOrigin', 'csrf'])]
    function AdminDelete($id)
    {
        return DataControllers\Comments::SoftDelete((int)$id);
    }

    #[API(path: '{id}/pin', route: ['permission' => ['comments.pin'], 'sameOrigin', 'csrf'])]
    function Pin($id)
    {
        DataControllers\Comments::TogglePin((int)$id);
        return new Response(true, "ok");
    }

    #[API(path: '{id}/report', route: ['requireLogin', 'sameOrigin', 'csrf', 'rateLimit' => [10, 600]])]
    function Report($id)
    {
        return DataControllers\Comments::Report((int)$id, $_POST["reason"] ?? "");
    }
}
