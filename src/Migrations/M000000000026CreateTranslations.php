<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dcore\Migrations;

use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\RevertibleMigrationInterface;
use Yiisoft\Db\Schema\Column\ColumnBuilder;

/**
 * Creates the translation tables read by yiisoft/translator-message-db: the source messages
 * and their translations. Each package seeds its own categories in them.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class M000000000026CreateTranslations implements RevertibleMigrationInterface
{
    public function up(MigrationBuilder $b): void
    {
        $b->createTable('{{%yii_source_message}}', [
            'id' => ColumnBuilder::bigPrimaryKey(),
            'category' => ColumnBuilder::string()->unique(false),
            'message_id' => ColumnBuilder::text(),
            'comment' => ColumnBuilder::text(),
        ]);
        $b->createTable('{{%yii_message}}', [
            'id' => ColumnBuilder::bigint(),
            'locale' => ColumnBuilder::string(16)->notNull()->unique(false),
            'translation' => ColumnBuilder::text(),
            'PRIMARY KEY([[id]], [[locale]])',
        ]);
        $b->addForeignKey('{{%yii_message}}', 'messages_sourceMessages_id', 'id', '{{%yii_source_message}}', 'id', 'CASCADE', 'RESTRICT');
    }

    public function down(MigrationBuilder $b): void
    {
        $b->dropTable('{{%yii_message}}');
        $b->dropTable('{{%yii_source_message}}');
    }
}
