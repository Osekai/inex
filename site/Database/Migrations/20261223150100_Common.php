<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

// the same tables as the old site, scripts-rust writes to some of them
final class Common extends AbstractMigration
{
    public function up(): void
    {
        $this->table('Common_Comments', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['null' => false, 'identity' => true, 'signed' => false])
            ->addColumn('Target_ID', 'integer', ['limit' => 11])
            ->addColumn('Target_Table', 'string', ['limit' => 40])
            ->addColumn('User_ID', 'integer', ['limit' => 11])
            ->addColumn('Parent_Comment_ID', 'integer', ['limit' => 8])
            ->addColumn('Text', 'text')
            ->addColumn('Date', 'datetime')
            ->addColumn('Is_Pinned', 'integer', ['limit' => 1])
            ->addColumn('Deleted', 'integer', ['limit' => 1, 'default' => 0, 'null' => false])
            ->addIndex(['Target_ID', 'Target_Table'], ['name' => 'idx_target'])
            ->addIndex(['User_ID'], ['name' => 'idx_user_id'])
            ->addIndex(['Parent_Comment_ID'], ['name' => 'idx_parent_comment'])
            ->create();

        $this->table('Common_Votes', ['id' => false, 'primary_key' => ['Target_ID', 'Target_Table', 'User_ID']])
            ->addColumn('Target_ID', 'integer', ['limit' => 11, 'null' => false])
            ->addColumn('Target_Table', 'string', ['limit' => 50, 'null' => false])
            ->addColumn('User_ID', 'integer', ['limit' => 11, 'null' => false])
            ->addIndex(['User_ID'], ['name' => 'idx_user_id'])
            ->create();

        $this->table('Common_Mods', ['id' => false])
            ->addColumn('ID', 'string', ['limit' => 4, 'null' => false])
            ->addColumn('Name', 'string', ['limit' => 50, 'null' => false])
            ->addColumn('Type', 'string', ['null' => true, 'default' => 'difficultyincrease'])
            ->addColumn('Description', 'string', ['null' => true])
            ->addColumn('Gamemode', 'string', ['null' => true])
            ->addIndex(['ID', 'Name', 'Gamemode'], ['unique' => true])
            ->create();

        $this->table('Common_Countries', ['id' => false, 'primary_key' => ['Country_Code']])
            ->addColumn('Country_Code', 'string', ['limit' => 11, 'null' => false])
            ->addColumn('Name', 'string', ['limit' => 100, 'null' => false])
            ->create();

        $this->table('Notifications', [
            'id' => false,
            'primary_key' => ['ID'],
        ])
            ->addColumn('ID', 'integer', ['null' => false, 'identity' => true])
            ->addColumn('SenderID', 'biginteger', ['null' => false, 'limit' => 20])
            ->addColumn('ReceiverID', 'biginteger', ['null' => false, 'limit' => 20])
            ->addColumn('Type', 'string', ['null' => false, 'limit' => 64])
            ->addColumn('Ref_Users', 'biginteger', ['null' => true, 'default' => null, 'limit' => 20])
            ->addColumn('Ref_Medals', 'integer', ['null' => true, 'default' => null, 'limit' => 11])
            ->addColumn('Ref_Snapshots', 'integer', ['null' => true, 'default' => null, 'limit' => 11])
            ->addColumn('Ref_Comments', 'integer', ['null' => true, 'default' => null, 'limit' => 11])
            ->addColumn('Ref_Comments_Reply', 'integer', ['null' => true, 'default' => null, 'limit' => 11])
            ->addColumn('Date', 'timestamp', [
                'null' => false,
                'default' => 'CURRENT_TIMESTAMP',
                'update' => 'CURRENT_TIMESTAMP',
            ])
            ->addColumn('Read', 'integer', ['null' => false, 'default' => '0', 'limit' => 1])
            ->addColumn('Dismissed', 'integer', ['null' => false, 'default' => '0', 'limit' => 1])
            ->addIndex(['SenderID', 'ReceiverID', 'Type', 'Ref_Users', 'Ref_Medals', 'Ref_Comments', 'Ref_Comments_Reply'], [
                'name' => 'R',
                'unique' => true,
            ])
            ->create();

        $this->table('System_Alerts', ['id' => 'ID'])
            ->addColumn('Start_At', 'datetime', ['null' => false])
            ->addColumn('End_At', 'datetime', ['null' => false])
            ->addColumn('Content', 'text', ['null' => false])
            ->addColumn('Link', 'string', ['null' => true, 'limit' => 512])
            ->addColumn('Dismissable', 'boolean', ['null' => false, 'default' => true])
            ->create();
    }

    public function down(): void
    {
        $this->table('System_Alerts')->drop()->save();
        $this->table('Notifications')->drop()->save();
        $this->table('Common_Countries')->drop()->save();
        $this->table('Common_Mods')->drop()->save();
        $this->table('Common_Votes')->drop()->save();
        $this->table('Common_Comments')->drop()->save();
    }
}
