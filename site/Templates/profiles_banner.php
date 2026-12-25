<!DOCTYPE html>
<html>
<head>
    <title>Profiles</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <?php // the theme's css and js, the script waits for the page like it did at the end of the body ?>
    <?= \Tirian\Frontend\Assets::EntryTags("pb-" . \Site\DataControllers\Profiles\Banners::$profiles_banner->content['Theme']['Key']) ?>
    <?php // medal-icon finds the svgs through this ?>
    <?php \Tirian\Frontend\View::PageData("medal-icons", \Site\DataControllers\Medals::IconsUrl()) ?>
    <style id="dyn-theme">
        :root {
        <?= \Site\DataControllers\Profiles\Banners::$themeParser->css ?>
        }
    </style>
    <script>
        const data = <?= json_encode(\Site\DataControllers\Profiles\Banners::$profiles_banner->content, JSON_HEX_TAG) ?>;
    </script>
</head>
<?php // the site's .gamemode-* classes set --hue, so on body they retint every --col-* var for the banner's mode ?>
<body class="gamemode-<?= htmlspecialchars($modeKey) ?>">
<div class="no-squircle banner <?= \Site\DataControllers\Profiles\Banners::$themeParser->classes ?>" id="banner">

    <?= $page; ?>
</div>
</body>
<style>
    * {
        padding: 0;
        margin: 0;
        box-sizing: border-box;
        font-family: 'Outfit', sans-serif;
    }
    body, html {
        background: transparent !important;
    }
</style>
</html>