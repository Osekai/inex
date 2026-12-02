<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class Translations extends AbstractMigration
{
    public function change(): void
    {
        // weblate units, synced by UpdateTranslations so /translate can go between lingui ids and weblate checksums
        $this->table('Translations_Units', [
            'id' => false,
            'primary_key' => ['Message_ID'],
        ])
            ->addColumn('Message_ID', 'string', [
                'null' => false,
                'limit' => 16,
            ])
            ->addColumn('Checksum', 'string', [
                'null' => false,
                'limit' => 32,
                'after' => 'Message_ID',
            ])
            ->addColumn('Source', 'text', [
                'null' => false,
                'after' => 'Checksum',
            ])
            ->addColumn('Context', 'string', [
                'null' => false,
                'default' => '',
                'limit' => 255,
                'after' => 'Source',
            ])
            ->addIndex(['Checksum'], [
                'name' => 'Checksum',
                'unique' => true,
            ])
            ->create();

        // which pages each message has been seen on in translate mode
        $this->table('Translations_Seen', [
            'id' => false,
            'primary_key' => ['Message_ID', 'Path'],
        ])
            ->addColumn('Message_ID', 'string', [
                'null' => false,
                'limit' => 16,
            ])
            ->addColumn('Path', 'string', [
                'null' => false,
                'limit' => 255,
                'after' => 'Message_ID',
            ])
            ->addColumn('Last_Seen', 'timestamp', [
                'null' => false,
                'default' => 'CURRENT_TIMESTAMP',
                'update' => 'CURRENT_TIMESTAMP',
                'after' => 'Path',
            ])
            ->create();
    }
}
