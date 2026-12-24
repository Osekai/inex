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

        // scripts-rust's public api, the browser asks it where you are in the queue
        $this->Key("SCRIPTS_API_URL", "string", default: "");
        // scripts-rust's private api
        $this->Key("SCRIPTS26_ADDRESS", "string", default: "");
        $this->Key("SCRIPTS26_PASSWORD", "string", default: "");

        // the ampra discord bot, does nothing without a token
        $this->Key("AMPRA_TOKEN", "string", default: "");
        $this->Key("AMPRA_SERVER", "string", default: "");

        // where the archive's screenshots and downloads are, empty is https://s3.osekai.net/
        $this->Key("S3_URL_PATH", "string", default: "");
        // uploading, renaming and deleting in the archive, needs the S3 keys and the aws sdk
        $this->Key("USE_S3", "bool", default: false);

        // the database from before tirian, only Single.ImportOld reads it
        $this->Key("OLD_DB_NAME", "string", default: "");
    }
}
