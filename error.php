<?php
register_shutdown_function( "fatal_handler" );

function fatal_handler() {
    $errfile = "unknown file";
    $errstr  = "shutdown";
    $errno   = E_CORE_ERROR;
    $errline = 0;

    $error = error_get_last();

    if($error !== NULL && $errno === E_ERROR) {
        $errno   = $error["type"];
        $errfile = $error["file"];
        $errline = $error["line"];
        $errstr  = $error["message"];

        $errfile = str_replace("/var/www/anthera/data/www/anthera.art", "", $errfile);

        $message = "There was a fatal error rendering this page";
        if (function_exists("tr")) {
            try {
                $message = tr("There was a fatal error rendering this page");
            } catch (\Throwable $e) {
            }
        }

        echo "<br><br><br><center><p>" . $message . "</p>";
        echo "<small>" . $errfile . ":" . $errline . " (" . $errstr . ")</small></center>";
    }
}