<$route
permission archive.admin
$>
<?php

use Tirian\Frontend\Embed;
use Tirian\Frontend\View;
use Tirian\Permissions;

View::Layout("Base");
View::Script("Archive.Admin");
Embed::SetTitle("Osekai Archive / Admin");
?>
<div class="archive-admin">
    <a class="archive-admin-back" href="/archive"><i data-lucide="chevron-left"></i> Back to Archive</a>
    <div class="archive-admin-columns">
        <div class="archive-admin-left">
    <?php if (Permissions::Has("archive.admin.version.create")) { ?>
        <div class="panel">
            <div class="panel-header">
                <h1>New Version</h1>
            </div>
            <div class="divider"></div>
            <div class="archive-admin-create" id="create"></div>
        </div>
    <?php } ?>
    <?php if (Permissions::Has("archive.admin.featured")) { ?>
        <div class="panel">
            <div class="panel-header">
                <h1>Featured</h1>
            </div>
            <div class="divider"></div>
            <p class="archive-admin-info">Versions shown in the big carousel on the Archive homepage, until their end date.</p>
            <div class="archive-admin-create" id="featured_create"></div>
            <div class="archive-admin-list" id="featured_list"></div>
        </div>
    <?php } ?>
        </div>
        <div class="archive-admin-right">
    <?php if (Permissions::Has("archive.admin.submissions")) { ?>
        <div class="panel">
            <div class="panel-header">
                <h1>Submissions</h1>
            </div>
            <div class="divider"></div>
            <div class="archive-admin-list" id="submissions"></div>
        </div>
    <?php } ?>
        </div>
    </div>
</div>
