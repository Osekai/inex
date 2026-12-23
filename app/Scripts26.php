<?php

namespace App;

use Site\AppConfig;
use Tirian\Debug\Timings;

// scripts-rust, keeps everyone's osu! data up to date
class Scripts26
{
    // a new user, so it fetches them straight away
    static function AddUser($id)
    {
        if (AppConfig::Get("SCRIPTS26_ADDRESS") == "") {
            return;
        }

        $timing = new Timings("scripts26");
        $curl = curl_init("http://" . AppConfig::Get("SCRIPTS26_ADDRESS") . "/queue/addUser");
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 3);
        curl_setopt($curl, CURLOPT_USERPWD, "inex:" . AppConfig::Get("SCRIPTS26_PASSWORD"));
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query(["id" => $id]));
        if (curl_exec($curl) === false) {
            error_log("scripts26 can't be reached: " . curl_error($curl));
        }
        $timing->Finish();
    }
}
