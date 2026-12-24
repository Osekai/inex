<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

// the WeblateConnector plugin has these tables now
final class Weblate extends AbstractMigration
{
    public function up(): void
    {
        $this->execute("INSERT IGNORE INTO Tirian_Weblate_Links (User_ID, Weblate_Username, Linked_At)
            SELECT User_ID, Weblate_Username, Linked_At FROM Translations_Weblate_Links");
        $this->execute("INSERT IGNORE INTO Tirian_Weblate_Contributions (Weblate_Username, Unit_ID, Language, Last_Change)
            SELECT Weblate_Username, Unit_ID, Language, Last_Change FROM Translations_Weblate_Contributions");

        $this->table('Translations_Weblate_Contributions')->drop()->save();
        $this->table('Translations_Weblate_Links')->drop()->save();
    }

    public function down(): void
    {
        $this->table('Translations_Weblate_Links', ['id' => false, 'primary_key' => ['User_ID']])
            ->addColumn('User_ID', 'integer', ['null' => false])
            ->addColumn('Weblate_Username', 'string', ['null' => false, 'limit' => 150])
            ->addColumn('Linked_At', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['Weblate_Username'], ['name' => 'Weblate_Username', 'unique' => true])
            ->create();
        $this->table('Translations_Weblate_Contributions', ['id' => false, 'primary_key' => ['Weblate_Username', 'Unit_ID']])
            ->addColumn('Weblate_Username', 'string', ['null' => false, 'limit' => 150])
            ->addColumn('Unit_ID', 'integer', ['null' => false])
            ->addColumn('Language', 'string', ['null' => false, 'limit' => 20])
            ->addColumn('Last_Change', 'datetime', ['null' => false])
            ->addIndex(['Language'])
            ->create();

        $this->execute("INSERT INTO Translations_Weblate_Links SELECT User_ID, Weblate_Username, Linked_At FROM Tirian_Weblate_Links");
        $this->execute("INSERT INTO Translations_Weblate_Contributions SELECT Weblate_Username, Unit_ID, Language, Last_Change FROM Tirian_Weblate_Contributions");
    }
}
