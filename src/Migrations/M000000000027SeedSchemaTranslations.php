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
use Yiisoft\Db\Query\Query;

/**
 * Seeds the dcore-schemas category, the labels, hints and option titles of the built-in
 * schemas, from src/i18n/schemas/<locale>.php. Only the keys the base does not hold yet are
 * added: a base that already has some of them gets the others.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class M000000000027SeedSchemaTranslations implements RevertibleMigrationInterface
{
    public const CATEGORY = 'dcore-schemas';
    public const TABLE_SOURCE = '{{%yii_source_message}}';
    public const TABLE_MESSAGE = '{{%yii_message}}';

    private const LOCALES = [
        'en',
        'de',
        'es',
        'fr',
        'it',
        'pt',
    ];

    public function up(MigrationBuilder $b): void
    {
        $i18nPath = dirname(__DIR__) . '/i18n/schemas';

        $knownKeys = [];
        $knownKeysQuery = (new Query($b->getDb()))
            ->select([
                'message_id',
            ])
            ->from(self::TABLE_SOURCE)
            ->andWhere([
                'category' => self::CATEGORY,
            ]);
        /** @var array{message_id: string} $sourceMessage */
        foreach ($knownKeysQuery->each() as $sourceMessage) {
            $knownKeys[$sourceMessage['message_id']] = true;
        }

        $messageMap = [];
        $sourceMessages = require ($i18nPath . '/en.php');
        foreach (array_keys($sourceMessages) as $messageId) {
            if (isset($knownKeys[$messageId]) === false) {
                $b->insert(self::TABLE_SOURCE, [
                    'category' => self::CATEGORY,
                    'message_id' => $messageId,
                ]);
                $messageMap[$messageId] = (int) $b->getDb()->getLastInsertID();
            }
        }

        $translationRows = [];
        foreach (self::LOCALES as $locale) {
            $messages = require ($i18nPath . '/' . $locale . '.php');
            foreach ($messages as $messageId => $messageData) {
                if (isset($messageMap[$messageId]) === true) {
                    $translationRows[] = [
                        $messageMap[$messageId],
                        $locale,
                        $messageData['message'],
                    ];
                }
            }
        }
        if (empty($translationRows) === false) {
            $b->insertBatch(self::TABLE_MESSAGE, $translationRows, [
                'id',
                'locale',
                'translation',
            ]);
        }
    }

    public function down(MigrationBuilder $b): void
    {
        $b->delete(self::TABLE_SOURCE, [
            'category' => self::CATEGORY,
        ]);
    }
}
