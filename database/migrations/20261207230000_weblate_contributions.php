<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class WeblateContributions extends AbstractMigration
{
    public function change(): void
    {
        // every string someone translated on weblate, synced daily by SyncTranslators
        // kept for everyone, not just linked users, so linking shows up straight away
        $this->table('Translations_Weblate_Contributions', ['id' => false, 'primary_key' => ['Weblate_Username', 'Unit_ID']])
            ->addColumn('Weblate_Username', 'string', ['null' => false, 'limit' => 150])
            ->addColumn('Unit_ID', 'integer', ['null' => false])
            ->addColumn('Language', 'string', ['null' => false, 'limit' => 20])
            ->addColumn('Last_Change', 'datetime', ['null' => false])
            ->addIndex(['Language'])
            ->create();
    }
}
