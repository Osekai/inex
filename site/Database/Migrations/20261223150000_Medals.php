<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

// the same tables as the old site, scripts-rust writes to some of them
final class Medals extends AbstractMigration
{
    public function up(): void
    {
        $this->table('Medals_Data', ['id' => false, 'primary_key' => ['Medal_ID']])
            ->addColumn('Medal_ID', 'integer', ['limit' => 4, 'null' => false])
            ->addColumn('Name', 'string', ['limit' => 50])
            ->addColumn('Link', 'string', ['limit' => 70])
            ->addColumn('Description', 'string', ['limit' => 500])
            ->addColumn('Gamemode', 'string', ['limit' => 8])
            ->addColumn('Grouping', 'string', ['limit' => 30])
            ->addColumn('Instructions', 'string', ['limit' => 500])
            ->addColumn('Ordering', 'integer', ['limit' => 2])
            ->addColumn('Frequency', 'float')
            ->addColumn('Count_Achieved_By', 'integer', ['limit' => 10])
            ->create();

        $this->table('Medals_Configuration', ['id' => false, 'primary_key' => ['Medal_ID']])
            ->addColumn('Medal_ID', 'integer', ['limit' => 4, 'null' => false])
            ->addColumn('Video_URL', 'string', ['limit' => 200])
            ->addColumn('First_Achieved_Date', 'datetime')
            ->addColumn('First_Achieved_User_ID', 'integer', ['limit' => 11])
            ->addColumn('Is_Solution_Found', 'integer', ['limit' => 1])
            ->addColumn('Supports_Lazer', 'integer', ['limit' => 1])
            ->addColumn('Is_Restricted', 'integer', ['limit' => 1])
            ->addColumn('Solution', 'string', ['limit' => 2000])
            ->addColumn('Date_Released', 'datetime')
            ->addColumn('Supports_Stable', 'integer', ['default' => 1, 'limit' => 1, 'null' => false])
            ->addIndex(['Date_Released'], ['name' => 'idx_date_released'])
            ->create();

        $this->table('Medals_Beatmaps', ['id' => false, 'primary_key' => ['ID'], 'collation' => 'utf8mb4_general_ci'])
            ->addColumn('ID', 'integer', ['null' => false, 'identity' => true])
            ->addColumn('Medal_ID', 'integer', ['limit' => 4])
            ->addColumn('Beatmap_ID', 'integer', ['limit' => 11])
            ->addColumn('Beatmap_Submitted_User_ID', 'integer', ['limit' => 11])
            ->addColumn('Beatmap_Submitted_Date', 'datetime')
            ->addColumn('Note', 'string', ['limit' => 2000])
            ->addColumn('Note_Submitted_User_ID', 'integer', ['limit' => 11])
            ->addColumn('Note_Submitted_Date', 'datetime')
            ->addColumn('Deleted', 'integer', ['limit' => 1, 'default' => 0, 'null' => false])
            ->addIndex(['Medal_ID'], ['name' => 'idx_medal_id'])
            ->addIndex(['Beatmap_ID'], ['name' => 'idx_beatmap_id'])
            ->create();

        $this->table('Medals_Favourites', ['id' => false, 'primary_key' => ['Medal_ID', 'User_ID']])
            ->addColumn('User_ID', 'integer', ['limit' => 11, 'null' => false])
            ->addColumn('Medal_ID', 'integer', ['limit' => 4, 'null' => false])
            ->create();

        $this->table('Medals_Solutions_Mods', ['id' => false, 'primary_key' => ['Medal_ID', 'Mod']])
            ->addColumn('Medal_ID', 'integer', ['limit' => 11, 'null' => false])
            ->addColumn('Mod', 'string', ['limit' => 4, 'null' => false])
            ->create();

        $this->table('Medals_Solutions_Beatmaps_Packs', ['id' => false, 'primary_key' => ['Medal_ID', 'Pack_ID', 'Gamemode']])
            ->addColumn('Medal_ID', 'integer', ['limit' => 11, 'null' => false])
            ->addColumn('Pack_ID', 'string', ['limit' => 8, 'null' => false])
            ->addColumn('Gamemode', 'string', ['limit' => 5, 'null' => false])
            ->addColumn('Maps_Count', 'integer', ['limit' => 6])
            ->addColumn('Maps_Length', 'integer', ['limit' => 6])
            ->addColumn('Name', 'string', ['limit' => 200, 'null' => false])
            ->addColumn('Link', 'string', ['limit' => 400, 'null' => false])
            ->create();

        $this->table('Beatmaps_Data', ['id' => false, 'primary_key' => ['Beatmap_ID'], 'collation' => 'utf8mb4_general_ci'])
            ->addColumn('Beatmap_ID', 'integer', ['limit' => 10, 'null' => false])
            ->addColumn('Beatmapset_ID', 'integer', ['limit' => 10, 'null' => false])
            ->addColumn('Mapper_ID', 'integer', ['limit' => 11, 'null' => false])
            ->addColumn('Gamemode', 'string', ['limit' => 5])
            ->addColumn('Song_Title', 'string', ['limit' => 80, 'null' => false])
            ->addColumn('Song_Artist', 'string', ['limit' => 80, 'null' => false])
            ->addColumn('Mapper_Name', 'string', ['limit' => 27])
            ->addColumn('Difficulty_Rating', 'double')
            ->addColumn('Difficulty_Name', 'string', ['limit' => 80])
            ->addColumn('Download_Unavailable', 'integer', ['limit' => 1])
            ->addColumn('Status', 'string', ['null' => true, 'default' => 'ranked'])
            ->create();

        $this->table('Beatmaps_Packs', ['id' => false, 'primary_key' => ['Beatmapset_ID', 'Pack_ID']])
            ->addColumn('Beatmapset_ID', 'integer', ['limit' => 10, 'null' => false])
            ->addColumn('Pack_ID', 'string', ['limit' => 10, 'null' => false])
            ->create();
    }

    public function down(): void
    {
        $this->table('Beatmaps_Packs')->drop()->save();
        $this->table('Beatmaps_Data')->drop()->save();
        $this->table('Medals_Solutions_Beatmaps_Packs')->drop()->save();
        $this->table('Medals_Solutions_Mods')->drop()->save();
        $this->table('Medals_Favourites')->drop()->save();
        $this->table('Medals_Beatmaps')->drop()->save();
        $this->table('Medals_Configuration')->drop()->save();
        $this->table('Medals_Data')->drop()->save();
    }
}
