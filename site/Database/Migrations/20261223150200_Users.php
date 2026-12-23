<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

// the same tables as the old site, scripts-rust writes to some of them
final class Users extends AbstractMigration
{
    public function up(): void
    {
        $this->table('System_Users', ['id' => false, 'primary_key' => ['User_ID']])
            ->addColumn('User_ID', 'integer', ['null' => false])
            ->addColumn('Name', 'string', ['limit' => 27])
            ->addColumn('Joined_Date', 'datetime')
            ->create();

        $this->table('Rankings_Users', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['limit' => 11, 'null' => false])
            ->addColumn('Accuracy_Catch', 'decimal', ['precision' => 5, 'scale' => 2])
            ->addColumn('Accuracy_Mania', 'decimal', ['precision' => 5, 'scale' => 2])
            ->addColumn('Accuracy_Standard', 'decimal', ['precision' => 5, 'scale' => 2])
            ->addColumn('Accuracy_Stdev', 'decimal', ['precision' => 5, 'scale' => 2])
            ->addColumn('Accuracy_Taiko', 'decimal', ['precision' => 5, 'scale' => 2])
            ->addColumn('Count_Badges', 'integer', ['limit' => 4])
            ->addColumn('Count_Maps_Loved', 'integer', ['limit' => 4])
            ->addColumn('Count_Maps_Ranked', 'integer', ['limit' => 4])
            ->addColumn('Count_Medals', 'integer', ['limit' => 4])
            ->addColumn('Count_Replays_Watched', 'integer', ['limit' => 10])
            ->addColumn('Count_Subscribers', 'integer', ['limit' => 7])
            ->addColumn('Country_Code', 'string', ['limit' => 3])
            ->addColumn('Is_Restricted', 'integer', ['limit' => 1])
            ->addColumn('Level_Catch', 'integer', ['limit' => 3])
            ->addColumn('Level_Mania', 'integer', ['limit' => 3])
            ->addColumn('Level_Standard', 'integer', ['limit' => 3])
            ->addColumn('Level_Stdev', 'integer', ['limit' => 3])
            ->addColumn('Level_Taiko', 'integer', ['limit' => 3])
            ->addColumn('Name', 'string', ['limit' => 27])
            ->addColumn('PP_Catch', 'decimal', ['precision' => 8, 'scale' => 2])
            ->addColumn('PP_Mania', 'decimal', ['precision' => 8, 'scale' => 2])
            ->addColumn('PP_Standard', 'decimal', ['precision' => 8, 'scale' => 2])
            ->addColumn('PP_Stdev', 'decimal', ['precision' => 8, 'scale' => 2])
            ->addColumn('PP_Taiko', 'decimal', ['precision' => 8, 'scale' => 2])
            ->addColumn('PP_Total', 'decimal', ['precision' => 8, 'scale' => 2])
            ->addColumn('Rank_Global_Catch', 'integer', ['limit' => 20])
            ->addColumn('Rank_Global_Mania', 'integer', ['limit' => 20])
            ->addColumn('Rank_Global_Standard', 'integer', ['limit' => 20])
            ->addColumn('Rank_Global_Taiko', 'integer', ['limit' => 20])
            ->addColumn('Rarest_Medal_Achieved', 'datetime')
            ->addColumn('Rarest_Medal_ID', 'integer', ['limit' => 4])
            ->addColumn('Count_SS_Catch', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_SS_Mania', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_SS_Standard', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_SS_Taiko', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_SSH_Catch', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_SSH_Mania', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_SSH_Standard', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_SSH_Taiko', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_S_Catch', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_S_Mania', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_S_Standard', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_S_Taiko', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_SH_Catch', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_SH_Mania', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_SH_Standard', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_SH_Taiko', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_A_Catch', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_A_Mania', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_A_Standard', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Count_A_Taiko', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Total_Hits_Catch', 'integer', ['limit' => 10, 'null' => true])
            ->addColumn('Total_Hits_Mania', 'integer', ['limit' => 10, 'null' => true])
            ->addColumn('Total_Hits_Standard', 'integer', ['limit' => 10, 'null' => true])
            ->addColumn('Total_Hits_Taiko', 'integer', ['limit' => 10, 'null' => true])
            ->addColumn('Play_Time_Catch', 'integer', ['limit' => 10, 'null' => true])
            ->addColumn('Play_Time_Mania', 'integer', ['limit' => 10, 'null' => true])
            ->addColumn('Play_Time_Standard', 'integer', ['limit' => 10, 'null' => true])
            ->addColumn('Play_Time_Taiko', 'integer', ['limit' => 10, 'null' => true])
            ->addColumn('Play_Count_Catch', 'integer', ['limit' => 10, 'null' => true])
            ->addColumn('Play_Count_Mania', 'integer', ['limit' => 10, 'null' => true])
            ->addColumn('Play_Count_Standard', 'integer', ['limit' => 10, 'null' => true])
            ->addColumn('Play_Count_Taiko', 'integer', ['limit' => 10, 'null' => true])
            ->addColumn('Total_Score_Catch', 'biginteger', ['null' => true])
            ->addColumn('Total_Score_Mania', 'biginteger', ['null' => true])
            ->addColumn('Total_Score_Standard', 'biginteger', ['null' => true])
            ->addColumn('Total_Score_Taiko', 'biginteger', ['null' => true])
            ->addColumn('Kudosu_Total', 'integer', ['limit' => 6, 'null' => true])
            ->addColumn('Join_Date', 'datetime', ['null' => true])
            ->addColumn('Ranked_Score_Catch', 'biginteger', ['null' => true])
            ->addColumn('Ranked_Score_Mania', 'biginteger', ['null' => true])
            ->addColumn('Ranked_Score_Standard', 'biginteger', ['null' => true])
            ->addColumn('Ranked_Score_Taiko', 'biginteger', ['null' => true])
            ->addIndex(['Count_Medals'], ['name' => 'idx_count_medals'])
            ->create();

        $this->table('Rankings_Users_Medals', ['id' => false, 'primary_key' => ['User_ID', 'Medal_ID']])
            ->addColumn('User_ID', 'integer', ['limit' => 11, 'null' => false])
            ->addColumn('Medal_ID', 'integer', ['limit' => 4, 'null' => false])
            ->addColumn('Achieved_At', 'datetime')
            ->addIndex(['Medal_ID'], ['name' => 'idx_medal_id'])
            ->addIndex(['Achieved_At'], ['name' => 'idx_achieved_at'])
            ->addIndex(['User_ID', 'Achieved_At'], ['name' => 'idx_user_achieved_at'])
            ->addIndex(['Achieved_At', 'User_ID'], ['name' => 'idx_achieved_at_user'])
            ->addIndex(['Medal_ID', 'Achieved_At'], ['name' => 'idx_medal_achieved'])
            ->create();

        // everyone there is a name for, tracked or logged in
        $this->execute("
            CREATE VIEW Merged_Users AS
            SELECT Rankings_Users.ID AS User_ID, Rankings_Users.Name AS Name FROM Rankings_Users
            UNION
            SELECT System_Users.User_ID AS User_ID, System_Users.Name AS Name FROM System_Users
        ");
    }

    public function down(): void
    {
        $this->execute("DROP VIEW IF EXISTS Merged_Users");
        $this->table('Rankings_Users_Medals')->drop()->save();
        $this->table('Rankings_Users')->drop()->save();
        $this->table('System_Users')->drop()->save();
    }
}
