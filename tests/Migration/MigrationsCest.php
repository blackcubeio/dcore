<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dcore\Tests\Migration;

use Blackcube\Dcore\Tests\Support\MigrationTester;
use Blackcube\Dcore\Tests\Support\MysqlHelper;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Migration\Informer\NullMigrationInformer;
use Yiisoft\Db\Migration\MigrationBuilder;
use Yiisoft\Db\Migration\Migrator;
use Yiisoft\Db\Migration\Service\MigrationService;
use Yiisoft\Db\Query\Query;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;
use Yiisoft\Injector\Injector;

/**
 * Runs every dcore migration up and down against a real MySQL database.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class MigrationsCest
{
    private const NAMESPACE = 'Blackcube\\Dcore\\Migrations';

    private const TABLES = [
        'hosts',
        'languages',
        'contentTranslationGroups',
        'tagTranslationGroups',
        'slugs',
        'elasticSchemas',
        'types',
        'types_elasticSchemas',
        'contents',
        'tags',
        'menus',
        'blocs',
        'contents_blocs',
        'contents_tags',
        'tags_blocs',
        'xeos',
        'xeos_blocs',
        'schemas_schemas',
        'sitemaps',
        'parameters',
        'globalXeos',
        'authors',
        'contents_authors',
        'tags_authors',
        'llmMenus',
        'addons',
        'yii_source_message',
        'yii_message',
    ];

    private ConnectionInterface $db;
    private Migrator $migrator;
    private MigrationService $service;

    public function _before(MigrationTester $I): void
    {
        $helper = new MysqlHelper();
        $this->db = $helper->createConnection();

        $containerConfig = ContainerConfig::create()
            ->withDefinitions([
                ConnectionInterface::class => $this->db,
            ]);
        $container = new Container($containerConfig);
        $injector = new Injector($container);

        $this->migrator = new Migrator($this->db, new NullMigrationInformer());
        $this->service = new MigrationService($this->db, $injector, $this->migrator);
        $this->service->setSourceNamespaces([self::NAMESPACE]);

        $builder = new MigrationBuilder($this->db, new NullMigrationInformer());
        $allTables = array_merge(array_reverse(self::TABLES), [
            'yii_migration',
            'migration',
        ]);
        foreach ($allTables as $table) {
            if ($this->db->getTableSchema($table, true) !== null) {
                $builder->dropTable($table);
            }
        }
    }

    public function testDiscoveryFinds29Migrations(MigrationTester $I): void
    {
        $migrations = $this->service->getNewMigrations();

        $I->assertCount(29, $migrations, 'Should discover 29 migrations');
    }

    public function testAllMigrationsUp(MigrationTester $I): void
    {
        $migrations = $this->service->getNewMigrations();

        foreach ($migrations as $class) {
            $migration = $this->service->makeMigration($class);
            $this->migrator->up($migration);
        }

        foreach (self::TABLES as $table) {
            $schema = $this->db->getTableSchema($table, true);
            $I->assertNotNull($schema, 'Table \'' . $table . '\' should exist after up');
        }

        $noLanguageColumn = $this->db->getTableSchema('types', true)->getColumn('noLanguage');
        $I->assertNotNull($noLanguageColumn, 'Column types.noLanguage should exist after up');
        $I->assertTrue($noLanguageColumn->isNotNull(), 'Column types.noLanguage should be not null');

        $count = (new Query($this->db))
            ->from('hosts')
            ->andWhere([
                'id' => 1,
                'name' => '*',
            ])
            ->count();
        $I->assertEquals(1, $count, 'Wildcard host (id=1, name=*) should exist');

        $sourceCount = (new Query($this->db))
            ->from('yii_source_message')
            ->andWhere([
                'category' => 'dcore-schemas',
            ])
            ->count();
        $I->assertEquals(170, $sourceCount, 'The 170 keys of the built-in schemas should be seeded');

        $leftTranslation = (new Query($this->db))
            ->select([
                'm.translation',
            ])
            ->from([
                's' => 'yii_source_message',
            ])
            ->innerJoin([
                'm' => 'yii_message',
            ], 'm.id = s.id')
            ->andWhere([
                's.category' => 'dcore-schemas',
                's.message_id' => 'Left',
                'm.locale' => 'fr',
            ])
            ->scalar();
        $I->assertEquals('Gauche', $leftTranslation, 'Left should be translated Gauche in fr');
    }

    public function testAllMigrationsUpDown(MigrationTester $I): void
    {
        $migrations = $this->service->getNewMigrations();
        foreach ($migrations as $class) {
            $migration = $this->service->makeMigration($class);
            $this->migrator->up($migration);
        }

        $history = array_keys($this->migrator->getHistory());
        foreach ($history as $class) {
            $migration = $this->service->makeRevertibleMigration($class);
            $this->migrator->down($migration);
        }

        foreach (self::TABLES as $table) {
            $schema = $this->db->getTableSchema($table, true);
            $I->assertNull($schema, 'Table \'' . $table . '\' should not exist after down');
        }
    }

    public function testAllMigrationsDownUpDownUp(MigrationTester $I): void
    {
        $history = array_keys($this->migrator->getHistory());
        foreach ($history as $class) {
            $this->migrator->down($this->service->makeRevertibleMigration($class));
        }
        $I->assertNull($this->db->getTableSchema('hosts', true), 'First down: hosts should not exist');

        $migrations = $this->service->getNewMigrations();
        foreach ($migrations as $class) {
            $this->migrator->up($this->service->makeMigration($class));
        }
        $I->assertNotNull($this->db->getTableSchema('hosts', true), 'First up: hosts should exist');

        $history = array_keys($this->migrator->getHistory());
        foreach ($history as $class) {
            $this->migrator->down($this->service->makeRevertibleMigration($class));
        }
        $I->assertNull($this->db->getTableSchema('hosts', true), 'Second down: hosts should not exist');

        $migrations = $this->service->getNewMigrations();
        foreach ($migrations as $class) {
            $this->migrator->up($this->service->makeMigration($class));
        }
        $I->assertNotNull($this->db->getTableSchema('hosts', true), 'Second up: hosts should exist');

        $migrations = $this->service->getNewMigrations();
        $I->assertCount(0, $migrations, 'No pending migrations after final up');
    }
}
