<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dcore\Helpers;

use Blackcube\Dcore\Models\Parameter;

/**
 * Read access to the parameters by domain and name, loaded once and kept in memory.
 *
 * A parameter may be given per language: the name then ends with a dot and the language id in upper case
 * (`SUMMARY.FR`). Asked with a language, the helper reads that name first and falls back to the plain one.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class ParameterHelper
{
    private static ?array $parameters = null;

    public static function get(string $domain, string $name, ?string $languageId = null): ?string
    {
        self::init();
        $value = null;
        if ($languageId !== null) {
            $value = self::$parameters[$domain][$name . '.' . strtoupper($languageId)] ?? null;
        }
        if ($value === null) {
            $value = self::$parameters[$domain][$name] ?? null;
        }
        return $value;
    }

    private static function init(): void
    {
        if (self::$parameters === null) {
            self::$parameters = [];
            $parametersQuery = Parameter::query();
            /** @var Parameter $parameter */
            foreach ($parametersQuery->each() as $parameter) {
                self::$parameters[$parameter->getDomain()][$parameter->getName()] = $parameter->getValue();
            }
        }
    }
}
