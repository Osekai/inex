<?php

namespace App;

use Site\DataControllers\Medals;
use Site\DataControllers\Rankings;
use Site\DataControllers\Users;
use Tirian\Plugins\WeblateConnector\WeblateProvider;

// what the WeblateConnector plugin needs to know about osekai
class Weblate extends WeblateProvider
{
    function Names($ids)
    {
        return Users::Names($ids);
    }

    function Avatar($id)
    {
        return "https://a.ppy.sh/" . $id;
    }

    // stand-in values for route parameters, pages translators have actually been on are tried before these
    function Examples($pattern)
    {
        if ($pattern === '/medals/{medal}') {
            $medal = Medals::First();
            if ($medal !== null) return [rawurlencode($medal)];
        }
        if ($pattern === '/badges/{badge}') {
            return ["kies_extreme_stats_tournament_winner"];
        }
        if ($pattern === '/profiles/{user}') {
            // someone else's profile, then your own for the owner-only bits
            return ["7562902", "me"];
        }
        if ($pattern === '/rankings/{ranking}') {
            return Rankings::PAGES;
        }
        return [];
    }
}
