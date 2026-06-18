<?php

namespace FileRouter\Symfony;

/**
 * Translates a file-router URL pattern into a Symfony route path + requirements.
 *
 *   /                  -> ['/',              []]
 *   /users/{id}        -> ['/users/{id}',    []]
 *   /files/{slug:*}    -> ['/files/{slug}',  ['slug' => '.+']]   (catch-all)
 *
 * Dynamic segments map straight across. Catch-all segments (`{slug:*}`) become
 * a normal Symfony parameter with a `.+` requirement so the placeholder also
 * matches slashes — resolving the catch-all entirely inside the loader.
 */
final class PatternTranslator
{
    /**
     * @return array{0:string,1:array<string,string>} [path, requirements]
     */
    public static function translate(string $pattern): array
    {
        $requirements = [];

        $path = \preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*):\*\}/',
            static function (array $m) use (&$requirements): string {
                $requirements[$m[1]] = '.+';
                return '{' . $m[1] . '}';
            },
            $pattern
        );

        return [$path, $requirements];
    }
}
