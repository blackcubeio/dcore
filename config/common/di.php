<?php

declare(strict_types=1);

/**
 * @copyright 2010-2027 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

use Blackcube\Dcore\Interfaces\JsonLdBuilderInterface;
use Blackcube\Dcore\Interfaces\PreviewContextInterface;
use Blackcube\Dcore\Interfaces\PreviewManagerInterface;
use Blackcube\Dcore\Interfaces\SlugGeneratorInterface;
use Blackcube\Dcore\Services\AddonService;
use Blackcube\Dcore\Services\DatabaseUpgrade;
use Blackcube\Dcore\Services\HazeltreeSlugGenerator;
use Blackcube\Dcore\Services\JsonLdBuilder;
use Blackcube\Dcore\Services\PreviewContext;
use Blackcube\Dcore\Migrations\M000000000027SeedSchemaTranslations;
use Blackcube\Dcore\Services\PreviewManager;
use Yiisoft\Definitions\DynamicReference;
use Yiisoft\Translator\CategorySource;
use Yiisoft\Translator\Message\Db\MessageSource;

/** @var array $params */

return [
    SlugGeneratorInterface::class => HazeltreeSlugGenerator::class,
    PreviewManagerInterface::class => PreviewManager::class,
    PreviewContextInterface::class => PreviewContext::class,
    JsonLdBuilderInterface::class => JsonLdBuilder::class,
    AddonService::class => [
        'class' => AddonService::class,
        '__construct()' => [
            'addons' => $params['blackcube/dcore']['addons'] ?? [],
        ],
    ],
    DatabaseUpgrade::class => [
        'class' => DatabaseUpgrade::class,
        '__construct()' => [
            'upgrades' => $params['blackcube/dcore']['upgrades'] ?? [],
        ],
    ],
    'translation.dcore-schemas' => [
        'class' => CategorySource::class,
        '__construct()' => [
            'name' => M000000000027SeedSchemaTranslations::CATEGORY,
            'reader' => DynamicReference::to(MessageSource::class),
        ],
        'tags' => [
            'translation.categorySource',
        ],
    ],
];
