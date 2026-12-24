<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

// the old site's Snapshots_* tables, called what the app is called now
final class Archive extends AbstractMigration
{
    public function up(): void
    {
        $this->table('Snapshots_Versions')->rename('Archive_Versions')->update();
        $this->table('Notifications')->renameColumn('Ref_Snapshots', 'Ref_Archive')->update();
        $this->execute("UPDATE Common_Comments SET Target_Table = 'Archive_Versions' WHERE Target_Table = 'Snapshots_Versions'");
        // snapshots.admin.* and the like
        $this->execute("UPDATE Tirian_Roles SET
            Permissions = REPLACE(Permissions, '\"snapshots.', '\"archive.'),
            Blocked_Permissions = REPLACE(Blocked_Permissions, '\"snapshots.', '\"archive.')");

        $this->table('Archive_Groups', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['null' => false, 'signed' => false, 'identity' => true])
            ->addColumn('Group_Name', 'string', ['null' => false, 'limit' => 64])
            ->addColumn('Order', 'integer', ['null' => false, 'default' => 0])
            ->create();

        $this->table('Archive_Versions_Screenshots', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['null' => false, 'signed' => false, 'identity' => true])
            ->addColumn('Version_ID', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Width', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Height', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Game_Screen', 'string', ['null' => true, 'limit' => 64])
            ->addColumn('Order', 'integer', ['null' => false, 'default' => 0])
            ->addIndex(['Version_ID', 'Order'])
            ->create();

        $this->table('Archive_Versions_Download_Mirrors', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['null' => false, 'signed' => false, 'identity' => true])
            ->addColumn('Version_ID', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Name', 'string', ['null' => false, 'limit' => 128])
            ->addColumn('URL', 'string', ['null' => false, 'limit' => 512])
            ->addIndex('Version_ID')
            ->create();

        $this->table('Archive_Submissions', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['null' => false, 'signed' => false, 'identity' => true])
            ->addColumn('User_ID', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Title', 'string', ['null' => false, 'limit' => 255])
            ->addColumn('Description', 'text', ['null' => true])
            ->addColumn('Link', 'string', ['null' => false, 'limit' => 512])
            ->addColumn('Date', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            // 0 pending, 1 accepted, 2 denied
            ->addColumn('Status', 'integer', ['null' => false, 'limit' => 1, 'default' => 0])
            ->addIndex('User_ID')
            ->addIndex('Status')
            ->addIndex('Date')
            ->create();

        $this->table('Archive_Featured', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['null' => false, 'signed' => false, 'identity' => true])
            ->addColumn('Version_ID', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Description', 'text', ['null' => false])
            ->addColumn('End_Date', 'datetime', ['null' => false])
            ->addColumn('Created_By', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Created_At', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex('Version_ID')
            ->addIndex('End_Date')
            ->create();

        // official changelog export from an osu! dev, only has dates, no versions. Single.ImportOld fills it
        $this->table('Archive_Changelog', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['null' => false, 'signed' => false, 'identity' => true])
            ->addColumn('Text', 'text', ['null' => false])
            ->addColumn('Type', 'string', ['null' => false, 'limit' => 16])
            ->addColumn('Branch', 'string', ['null' => false, 'limit' => 64])
            ->addColumn('Author', 'string', ['null' => true, 'limit' => 64])
            ->addColumn('Area', 'string', ['null' => true, 'limit' => 64])
            ->addColumn('Date', 'date', ['null' => false])
            ->addIndex(['Branch', 'Date'])
            ->create();
    }

    public function down(): void
    {
        $this->table('Archive_Changelog')->drop()->save();
        $this->table('Archive_Featured')->drop()->save();
        $this->table('Archive_Submissions')->drop()->save();
        $this->table('Archive_Versions_Download_Mirrors')->drop()->save();
        $this->table('Archive_Versions_Screenshots')->drop()->save();
        $this->table('Archive_Groups')->drop()->save();

        $this->execute("UPDATE Tirian_Roles SET
            Permissions = REPLACE(Permissions, '\"archive.', '\"snapshots.'),
            Blocked_Permissions = REPLACE(Blocked_Permissions, '\"archive.', '\"snapshots.')");
        $this->execute("UPDATE Common_Comments SET Target_Table = 'Snapshots_Versions' WHERE Target_Table = 'Archive_Versions'");
        $this->table('Notifications')->renameColumn('Ref_Archive', 'Ref_Snapshots')->update();
        $this->table('Archive_Versions')->rename('Snapshots_Versions')->update();
    }
}
