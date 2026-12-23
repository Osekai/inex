<$route
permission donations.admin
$>
<?php

use Tirian\Frontend\Embed;
use Tirian\Frontend\View;

View::Layout("Base");
Embed::SetTitle("Osekai / Admin / Donations");
?>
<div class="admin-donations">
    <div class="admin-donations-columns">
        <div class="admin-donations-left">
            <div class="panel">
                <div class="panel-header">
                    <h1>Add Donation</h1>
                </div>
                <div class="divider"></div>
                <p class="admin-donations-info">Roles get updated automatically: any donation is Tier 1, £50 and up is Tier 2, £100 and up is Tier 3.</p>
                <div class="admin-donations-create" id="create"></div>
            </div>
        </div>
        <div class="admin-donations-right">
            <div class="panel">
                <div class="panel-header">
                    <h1>Donators</h1>
                </div>
                <div class="divider"></div>
                <div class="admin-donations-list" id="list"></div>
            </div>
        </div>
    </div>
</div>
