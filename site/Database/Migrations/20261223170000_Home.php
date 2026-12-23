<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

// the same tables as the old site, for the homepage and /admin/donations
// the donations themselves come over with Single.ImportOld
final class Home extends AbstractMigration
{
    public function up(): void
    {
        // one row per donation, a user can have lots, they get combined at query time
        $this->table('Home_Donations', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['null' => false, 'signed' => false, 'identity' => true])
            ->addColumn('User_ID', 'integer', ['null' => false])
            ->addColumn('Amount', 'decimal', ['null' => false, 'precision' => 10, 'scale' => 2])
            ->addColumn('Currency', 'string', ['null' => false, 'limit' => 3])
            ->addColumn('Name_Fallback', 'string', ['null' => true, 'limit' => 100])
            ->addColumn('Note', 'text', ['null' => true])
            ->addColumn('Donated_At', 'date', ['null' => false])
            ->addColumn('Added_By', 'integer', ['null' => true])
            ->addColumn('Added_At', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex('User_ID')
            ->create();

        // osekai user <-> weblate account, so translators get credited
        $this->table('Translations_Weblate_Links', ['id' => false, 'primary_key' => ['User_ID']])
            ->addColumn('User_ID', 'integer', ['null' => false])
            ->addColumn('Weblate_Username', 'string', ['null' => false, 'limit' => 150])
            ->addColumn('Linked_At', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['Weblate_Username'], ['name' => 'Weblate_Username', 'unique' => true])
            ->create();

        // every string someone translated on weblate
        $this->table('Translations_Weblate_Contributions', ['id' => false, 'primary_key' => ['Weblate_Username', 'Unit_ID']])
            ->addColumn('Weblate_Username', 'string', ['null' => false, 'limit' => 150])
            ->addColumn('Unit_ID', 'integer', ['null' => false])
            ->addColumn('Language', 'string', ['null' => false, 'limit' => 20])
            ->addColumn('Last_Change', 'datetime', ['null' => false])
            ->addIndex(['Language'])
            ->create();
    }

    public function down(): void
    {
        $this->table('Translations_Weblate_Contributions')->drop()->save();
        $this->table('Translations_Weblate_Links')->drop()->save();
        $this->table('Home_Donations')->drop()->save();
    }
}
