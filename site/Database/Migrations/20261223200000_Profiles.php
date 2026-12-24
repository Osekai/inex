<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

// the same tables as the old site
final class Profiles extends AbstractMigration
{
    public function up(): void
    {
        $this->table('Profiles_Data', ['id' => false, 'primary_key' => ['User_ID']])
            ->addColumn('User_ID', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Bio', 'text', ['null' => true])
            ->addColumn('Favourite_Medal', 'integer', ['null' => true, 'signed' => false])
            ->addIndex('User_ID', ['unique' => true])
            ->addIndex('Favourite_Medal')
            ->create();

        $this->table('Profiles_Goals', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['null' => false, 'signed' => false, 'identity' => true])
            ->addColumn('User_ID', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Value', 'string', ['null' => false, 'limit' => 200])
            ->addColumn('Type', 'string', ['null' => false, 'limit' => 50])
            ->addColumn('Gamemode', 'string', ['null' => true, 'limit' => 20])
            ->addColumn('Creation_Date', 'datetime', ['null' => false])
            ->addColumn('Claimed', 'datetime', ['null' => true])
            ->addIndex('User_ID')
            ->addIndex(['User_ID', 'Value', 'Type', 'Gamemode'], ['unique' => true])
            ->create();

        $this->table('Profiles_Timeline', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['null' => false, 'signed' => false, 'identity' => true])
            ->addColumn('User_ID', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Date', 'date', ['null' => false])
            ->addColumn('Note', 'string', ['null' => false, 'limit' => 500])
            ->addColumn('Mode', 'string', ['null' => true, 'limit' => 50])
            ->addIndex('User_ID')
            ->addIndex(['User_ID', 'Date', 'Note', 'Mode'], ['unique' => true])
            ->create();

        $this->table('Profiles_Banners', ['id' => 'ID', 'row_format' => 'DYNAMIC'])
            ->addColumn('User_ID', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Created_At', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('Last_Updated', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addColumn('Settings', 'json', ['null' => true])
            ->addColumn('Theme_Key', 'string', ['null' => true, 'limit' => 128])
            ->addColumn('Name', 'string', ['null' => true, 'limit' => 128])
            ->addColumn('Gamemode', 'string', ['null' => true, 'limit' => 12])
            ->addIndex('User_ID')
            ->create();

        $this->table('Profiles_Banners_Themes', ['id' => 'ID', 'row_format' => 'DYNAMIC'])
            ->addColumn('Key', 'string', ['null' => false, 'limit' => 128])
            ->addColumn('Name', 'string', ['null' => false, 'limit' => 128])
            ->addColumn('Resolution', 'string', ['null' => false, 'limit' => 128])
            ->addColumn('Category', 'string', ['null' => false, 'limit' => 128])
            ->addColumn('Settings', 'json', ['null' => true])
            ->addColumn('Hidden', 'boolean', ['null' => false, 'default' => false])
            ->addIndex('Name')
            ->addIndex('Key', ['unique' => true])
            ->create();

        $this->table('Profiles_Visits', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['null' => false, 'signed' => false, 'identity' => true])
            ->addColumn('Visitor_User_ID', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Visited_User_ID', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Date', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['Visited_User_ID', 'Date'])
            ->addIndex(['Visitor_User_ID', 'Date'])
            ->addIndex(['Date'])
            ->create();
    }

    public function down(): void
    {
        $this->table('Profiles_Visits')->drop()->save();
        $this->table('Profiles_Banners_Themes')->drop()->save();
        $this->table('Profiles_Banners')->drop()->save();
        $this->table('Profiles_Timeline')->drop()->save();
        $this->table('Profiles_Goals')->drop()->save();
        $this->table('Profiles_Data')->drop()->save();
    }
}
