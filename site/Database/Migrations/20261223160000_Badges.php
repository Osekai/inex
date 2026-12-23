<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

// the same tables as the old site, scripts-rust writes to some of them
final class Badges extends AbstractMigration
{
    public function up(): void
    {
        $this->table('Badges_Data', ['id' => false, 'primary_key' => ['ID', 'Name']])
            ->addColumn('ID', 'integer', ['limit' => 8, 'null' => false])
            ->addColumn('Name', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('Image_URL', 'string', ['limit' => 100, 'null' => false])
            ->create();

        $this->table('Badges_Users', ['id' => false, 'primary_key' => ['Badge_ID', 'User_ID']])
            ->addColumn('Badge_ID', 'integer', ['limit' => 8, 'null' => false])
            ->addColumn('User_ID', 'integer', ['limit' => 11, 'null' => false])
            ->addColumn('Description', 'string', ['limit' => 2000])
            ->addColumn('Date_Awarded', 'datetime')
            ->addIndex(['User_ID'], ['name' => 'idx_user_id'])
            ->create();
    }

    public function down(): void
    {
        $this->table('Badges_Users')->drop()->save();
        $this->table('Badges_Data')->drop()->save();
    }
}
