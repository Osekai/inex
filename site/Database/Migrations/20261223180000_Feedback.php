<?php

declare(strict_types=1);

use Phinx\Db\Adapter\MysqlAdapter;
use Phinx\Migration\AbstractMigration;

// the same tables as the old site
final class Feedback extends AbstractMigration
{
    public function up(): void
    {
        $this->table('UserFeedback_Feedback', ['id' => 'ID', 'row_format' => 'DYNAMIC'])
            ->addColumn('Type', 'string', ['null' => false, 'limit' => 128])
            ->addColumn('Secret', 'string', ['null' => true, 'limit' => 128])
            ->addColumn('TypeReadable', 'string', ['null' => true, 'limit' => 128])
            ->addColumn('Feedback', 'text', ['null' => false, 'limit' => MysqlAdapter::TEXT_LONG])
            ->addColumn('Rating', 'float', ['null' => true])
            ->addColumn('Priority', 'string', ['null' => false, 'limit' => 16, 'default' => 'low'])
            ->addColumn('Timestamp', 'string', ['null' => false, 'limit' => 64])
            ->addColumn('UserTimestamp', 'string', ['null' => true, 'limit' => 64])
            ->addColumn('Creator', 'biginteger')
            ->create();

        $this->table('UserFeedback_Bug', ['id' => 'ID', 'row_format' => 'DYNAMIC'])
            ->addColumn('Type', 'string', ['null' => false, 'limit' => 128])
            ->addColumn('Secret', 'string', ['null' => true, 'limit' => 128])
            ->addColumn('TypeReadable', 'string', ['null' => true, 'limit' => 128])
            ->addColumn('Problem', 'text', ['null' => false, 'limit' => MysqlAdapter::TEXT_LONG])
            ->addColumn('Reproduce', 'text', ['null' => true, 'limit' => MysqlAdapter::TEXT_LONG])
            ->addColumn('Expected', 'text', ['null' => true, 'limit' => MysqlAdapter::TEXT_LONG])
            ->addColumn('Priority', 'string', ['null' => false, 'limit' => 16, 'default' => 'medium'])
            ->addColumn('UserAgent', 'string', ['null' => true, 'limit' => 512])
            ->addColumn('Url', 'string', ['null' => true, 'limit' => 512])
            ->addColumn('Referrer', 'string', ['null' => true, 'limit' => 512])
            ->addColumn('Viewport', 'string', ['null' => true, 'limit' => 32])
            ->addColumn('Screen', 'string', ['null' => true, 'limit' => 32])
            ->addColumn('DevicePixelRatio', 'float', ['null' => true])
            ->addColumn('ColorDepth', 'integer', ['null' => true])
            ->addColumn('Language', 'string', ['null' => true, 'limit' => 16])
            ->addColumn('Timezone', 'string', ['null' => true, 'limit' => 64])
            ->addColumn('Memory', 'float', ['null' => true])
            ->addColumn('Cores', 'integer', ['null' => true])
            ->addColumn('Online', 'boolean', ['null' => true])
            ->addColumn('Timestamp', 'string', ['null' => false, 'limit' => 64])
            ->addColumn('UserTimestamp', 'string', ['null' => true, 'limit' => 64])
            ->addColumn('Creator', 'biginteger')
            ->create();

        // notifications about archive comments need the version's name, the rest of archive comes later
        $this->table('Snapshots_Versions', ['id' => false, 'primary_key' => ['ID']])
            ->addColumn('ID', 'integer', ['null' => false, 'signed' => false, 'identity' => true])
            ->addColumn('Version', 'string', ['null' => false, 'limit' => 64])
            ->addColumn('Release_Date', 'date', ['null' => true])
            ->addColumn('Group_ID', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('Flag_Auto_Updates', 'integer', ['null' => false, 'limit' => 1, 'default' => 0])
            ->addColumn('Flag_Requires_Server', 'integer', ['null' => false, 'limit' => 1, 'default' => 0])
            ->addColumn('File_Format', 'string', ['null' => true, 'limit' => 16])
            ->addColumn('File_Size', 'biginteger', ['null' => true, 'signed' => false])
            ->addColumn('Published', 'integer', ['null' => false, 'limit' => 1, 'default' => 0])
            ->addColumn('Meta_Name', 'string', ['null' => true, 'limit' => 128])
            ->addColumn('Meta_Archival_Date', 'datetime', ['null' => true])
            ->addColumn('Meta_Archiver_ID', 'integer', ['null' => true, 'signed' => false])
            ->addColumn('Meta_Description', 'text', ['null' => true])
            ->addColumn('Meta_Extra_Info', 'text', ['null' => true])
            ->addColumn('Meta_Changelog_Notes', 'text', ['null' => true])
            ->addColumn('Meta_Changelog_Link', 'string', ['null' => true, 'limit' => 255])
            ->addColumn('Meta_Video', 'string', ['null' => true, 'limit' => 64])
            ->addColumn('Analytics_Views', 'integer', ['null' => false, 'signed' => false, 'default' => 0])
            ->addColumn('Analytics_Downloads', 'integer', ['null' => false, 'signed' => false, 'default' => 0])
            ->addIndex('Version', ['unique' => true])
            ->addIndex('Group_ID')
            ->addIndex('Release_Date')
            ->addIndex('Meta_Archiver_ID')
            ->addIndex('Published')
            ->create();
    }

    public function down(): void
    {
        $this->table('Snapshots_Versions')->drop()->save();
        $this->table('UserFeedback_Bug')->drop()->save();
        $this->table('UserFeedback_Feedback')->drop()->save();
    }
}
