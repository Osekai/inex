<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class WeblateLinks extends AbstractMigration
{
    public function change(): void
    {
        // osekai user <-> weblate account, so translators get credited
        $this->table('Translations_Weblate_Links', ['id' => false, 'primary_key' => ['User_ID']])
            ->addColumn('User_ID', 'integer', ['null' => false])
            ->addColumn('Weblate_Username', 'string', ['null' => false, 'limit' => 150])
            ->addColumn('Linked_At', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['Weblate_Username'], ['name' => 'Weblate_Username', 'unique' => true])
            ->create();

        // one time codes the weblate bridge uses to find who's linking, only live for a few minutes
        $this->table('Translations_Weblate_Link_Codes', ['id' => false, 'primary_key' => ['Code']])
            ->addColumn('Code', 'string', ['null' => false, 'limit' => 64])
            ->addColumn('User_ID', 'integer', ['null' => false])
            ->addColumn('Created_At', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex('User_ID')
            ->create();
    }
}
