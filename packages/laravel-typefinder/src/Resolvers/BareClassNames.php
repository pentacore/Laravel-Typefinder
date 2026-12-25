<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Resolvers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Pentacore\Typefinder\Support\GeneratedClasses;
use Throwable;

/**
 * Finds the models, enums and resources a TypeScript type in an attribute
 * names without `::class` (`'TeamResource'`, `'Status | null'`), so the
 * renderer imports them as it does a class-string (#278, #297, #299).
 */
final readonly class BareClassNames
{
    private PhpDocReader $phpDocReader;

    /**
     * @param  list<string>  $typeScriptNames  names that are always the TypeScript type, whatever class has them
     */
    public function __construct(private GeneratedClasses $classes, private array $typeScriptNames = [])
    {
        $this->phpDocReader = new PhpDocReader(static function (string $message): void {});
    }

    /**
     * The types an attribute on the class declares, each {@see self::qualify()}d.
     *
     * @param  array<string, string>  $types
     * @param  class-string  $class
     * @return array<string, string>
     */
    public function qualifyAll(array $types, string $class): array
    {
        $scopes = [];
        $scope = $this->phpDocReader->scopeFor($class, $class, $scopes);

        return array_map(fn (string $type): string => $this->qualify($type, $scope), array_map(strval(...), $types));
    }

    /**
     * The TypeScript or class-string type with each bare model, enum or
     * resource name fully qualified: resolved through the imports of the
     * file it is written in, else matched against the one generated class of
     * that name. Quoted text, object keys and every other name are kept.
     */
    public function qualify(string $type, ?PhpDocScope $scope): string
    {
        return (string) preg_replace_callback(
            '/([\'"`])(?:\\\\.|(?!\1).)*\1|(?<![\\\\\w$.])[A-Za-z_]\w*(?![\w\\\\]|\s*\??:)/s',
            function (array $match) use ($scope): string {
                if (isset($match[1])) {
                    return $match[0];
                }

                $fqcn = $this->generatedClass($match[0], $scope);

                return $fqcn === null ? $match[0] : '\\'.$fqcn;
            },
            $type,
        );
    }

    /**
     * The model, enum or resource a bare name stands for, or null.
     */
    private function generatedClass(string $name, ?PhpDocScope $scope): ?string
    {
        if (in_array($name, [...PagePropType::sharedKeywords(), ...$this->typeScriptNames], true)) {
            return null;
        }

        $fqcn = $scope?->resolveName($name);

        try {
            if ($fqcn !== null && (enum_exists($fqcn) || (class_exists($fqcn) && (is_subclass_of($fqcn, Model::class) || is_subclass_of($fqcn, JsonResource::class))))) {
                return $fqcn;
            }
        } catch (Throwable) {
            // A class file that fails to load is no class here either.
        }

        return $this->classes->named($name);
    }
}
