<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class VotesDate extends AbstractMigration
{
    public function change(): void
    {
        $this->table('Common_Votes')
            // null for votes from before this, a default would give them today's date
            ->addColumn('Date', 'datetime', ['null' => true])
            ->update();
    }
}
