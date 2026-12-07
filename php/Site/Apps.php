<?php

namespace Site;

class Apps
{
    // the apps in the navbar, by url
    static function All()
    {
        return [
            //'/' => ['label' => 'home', 'icon' => '/public/img/branding/app/home.svg'],
            '/medals' => ['label' => 'medals', 'icon' => '/public/img/branding/app/medals.svg'],
            '/badges' => ['label' => 'badges', 'icon' => '/public/img/branding/app/badges.svg'],
            '/rankings' => ['label' => 'rankings', 'icon' => '/public/img/branding/app/rankings.svg'],
            '/profiles' => ['label' => 'profiles', 'icon' => '/public/img/branding/app/profiles.svg'],
            '/archive' => ['label' => 'archive', 'icon' => '/public/img/branding/app/snapshots.svg'],
        ];
    }
}
