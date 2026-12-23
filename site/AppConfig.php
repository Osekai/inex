<?php

namespace Site;

use Tirian\Config\AppConfigProvider;

class AppConfig extends AppConfigProvider
{
    function Define()
    {
        $this->Key("USE_MEMCACHE", "bool", default: false);

        // discord webhooks, medal edits have their own
        $this->Key("MOD_WEBHOOK", "string", default: "");
        $this->Key("MOD_WEBHOOK_EDITS", "string", default: "");

        // scripts-rust's private api
        $this->Key("SCRIPTS26_ADDRESS", "string", default: "");
        $this->Key("SCRIPTS26_PASSWORD", "string", default: "");

        // the database from before tirian, only Single.ImportOld reads it
        $this->Key("OLD_DB_NAME", "string", default: "");
    }
}
