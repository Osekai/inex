<?php

namespace Site\Routes\Api;

use Site\DataControllers;
use Tirian\API\API;
use Tirian\API\ApiRoutes;
use Tirian\API\Response;
use Tirian\Plugins\Session\Session;

// /api/feedback/...
class Feedback extends ApiRoutes
{
    #[API(path: 'bug', route: ['requireLogin', 'sameOrigin', 'csrf', 'rateLimit' => [10, 600]])]
    function Bug()
    {
        if ($this->Text('problem') === '') {
            return Response::UserError(trText("Please describe the problem first"));
        }

        // TODO: we probably shouldn't send *all* of this, lol - bit too much info for osekai (fine for anthera)
        $item = [
            "UserAgent" => $_SERVER['HTTP_USER_AGENT'] ?? $this->Text('userAgent'),
            "Url" => $this->Text('url'),
            "Referrer" => $this->Text('referrer'),
            "Viewport" => $this->Text('viewport'),
            "Screen" => $this->Text('screen'),
            "DevicePixelRatio" => $this->Decimal('devicePixelRatio'),
            "ColorDepth" => $this->WholeNumber('colorDepth'),
            "Language" => $this->Text('language'),
            "Timezone" => $this->Text('timezone'),
            "Memory" => $this->Decimal('memory'),
            "Cores" => $this->WholeNumber('cores'),
            "Online" => $this->Boolean('online'),
            "Problem" => $this->Text('problem'),
            "Reproduce" => $this->Text('reproduce'),
            "Expected" => $this->Text('expected'),
            "Priority" => $this->Text('priority', 'medium'),
            "Type" => $this->Text('type', 'unknown'),
            "TypeReadable" => $this->Text('readableType', $this->Text('type', 'unknown')),
            "Timestamp" => date('c'),
            "UserTimestamp" => $this->Text('timestamp'),
            "Secret" => md5(bin2hex(random_bytes(16))),
            "Creator" => Session::UserID()
        ];

        return DataControllers\Feedback::Create($item, "bug");
    }

    #[API(path: 'feedback', route: ['requireLogin', 'sameOrigin', 'csrf', 'rateLimit' => [10, 600]])]
    function Feedback()
    {
        if ($this->Text('feedback') === '' && !$this->Decimal('rating')) {
            return Response::UserError(trText("Please leave a rating or write something first"));
        }

        $item = [
            "Feedback" => $this->Text('feedback'),
            "Rating" => $this->Decimal('rating'),
            "Priority" => $this->Text('priority', 'medium'),
            "Type" => $this->Text('type', 'unknown'),
            "TypeReadable" => $this->Text('readableType', $this->Text('type', 'unknown')),
            "Timestamp" => date('c'),
            "UserTimestamp" => $this->Text('timestamp'),
            "Secret" => md5(bin2hex(random_bytes(16))),
            "Creator" => Session::UserID()
        ];

        return DataControllers\Feedback::Create($item, "feedback");
    }

    private function Text($key, $default = '')
    {
        return trim((string)($_POST[$key] ?? $default));
    }

    private function Decimal($key)
    {
        if (!isset($_POST[$key]) || $_POST[$key] === '') {
            return null;
        }
        return (float)$_POST[$key];
    }

    private function WholeNumber($key)
    {
        if (!isset($_POST[$key]) || $_POST[$key] === '') {
            return null;
        }
        return (int)$_POST[$key];
    }

    private function Boolean($key)
    {
        if (!isset($_POST[$key]) || $_POST[$key] === '') {
            return null;
        }
        return filter_var($_POST[$key], FILTER_VALIDATE_BOOLEAN);
    }
}
