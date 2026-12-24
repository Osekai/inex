<?php

use Tirian\Frontend\View;

// translators have the old address bookmarked, the query string goes along
$query = $_SERVER["QUERY_STRING"] ?? "";
if ($query !== "") {
    $query = "?" . $query;
}
View::Redirect("/tirian/translate" . $query);
