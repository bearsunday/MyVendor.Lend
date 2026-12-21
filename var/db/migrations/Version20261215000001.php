<?php

declare(strict_types=1);

namespace MyVendor\Lend\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261215000001 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Create loans table';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $loans = $schema->createTable('loans');
        $loans->addColumn('id', 'string', ['length' => 36]);
        $loans->addColumn('item_name', 'string', ['length' => 50]);
        $loans->addColumn('borrower_name', 'string', ['length' => 50]);
        $loans->addColumn('lent_on', 'date');
        $loans->addColumn('returned_on', 'date', ['notnull' => false]);
        $loans->setPrimaryKey(['id']);
        $loans->addIndex(['returned_on', 'lent_on'], 'idx_loans_order');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $schema->dropTable('loans');
    }
}
