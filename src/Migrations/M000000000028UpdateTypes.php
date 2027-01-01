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
 * Migration to update the types table
 *
 * Adds noLanguage: the language of an element of the type is not forced on the request.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class M000000000028UpdateTypes implements RevertibleMigrationInterface
{
    public function up(MigrationBuilder $b): void
    {
        $b->addColumn('{{%types}}', 'noLanguage', ColumnBuilder::boolean()->notNull()->defaultValue(false));
    }

    public function down(MigrationBuilder $b): void
    {
        $b->dropColumn('{{%types}}', 'noLanguage');
    }
}
