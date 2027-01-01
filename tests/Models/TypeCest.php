<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dcore\Tests\Models;

use Blackcube\Dcore\Models\Type;
use Blackcube\Dcore\Tests\Support\DatabaseCestTrait;
use Blackcube\Dcore\Tests\Support\ModelsTester;

/**
 * Type model tests against a real MySQL database.
 *
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class TypeCest
{
    use DatabaseCestTrait;

    public function testInsert(ModelsTester $I): void
    {
        $type = new Type();
        $type->setName('page');
        $type->setHandler('site/view');

        $type->save();

        $I->assertNotNull($type->getId());
        $I->assertTrue($type->isContentAllowed());
        $I->assertTrue($type->isTagAllowed());
        $I->assertFalse($type->isNoLanguage());
        $I->assertNotNull($type->getDateCreate());
    }

    public function testUpdate(ModelsTester $I): void
    {
        $type = new Type();
        $type->setName('article');
        $type->save();

        $type->setContentAllowed(false);
        $type->setTagAllowed(false);
        $type->save();

        $I->assertFalse($type->isContentAllowed());
        $I->assertFalse($type->isTagAllowed());
        $I->assertNotNull($type->getDateUpdate());
    }

    public function testNoLanguage(ModelsTester $I): void
    {
        $type = new Type();
        $type->setName('language redirection');
        $type->setNoLanguage(true);
        $type->save();

        $storedType = Type::query()->andWhere([
            'id' => $type->getId(),
        ])->one();
        $I->assertTrue($storedType->isNoLanguage());
    }

    public function testDelete(ModelsTester $I): void
    {
        $type = new Type();
        $type->setName('deletable');
        $type->save();

        $id = $type->getId();
        $type->delete();

        $found = Type::query()->andWhere(['id' => $id])->one();
        $I->assertNull($found);
    }
}
