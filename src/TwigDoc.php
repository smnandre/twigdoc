<?php

declare(strict_types=1);

namespace TwigDoc;

use TwigDoc\Parser\AnnotationParser;
use TwigDoc\Parser\TemplateDefinition;
use TwigDoc\Twig\TwigDocExtension;
use TwigDoc\Validator\RuntimeValidator;

final class TwigDoc
{
    public static function extension(bool $validate = true): TwigDocExtension
    {
        return new TwigDocExtension($validate);
    }

    public static function parse(string $templatePath): ?TemplateDefinition
    {
        $source = @file_get_contents($templatePath);
        if ($source === false) {
            return null;
        }

        return (new AnnotationParser())->parse($source, $templatePath);
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function validate(string $templatePath, array $context): void
    {
        $definition = self::parse($templatePath);
        if ($definition !== null) {
            (new RuntimeValidator())->validate($definition, $context);
        }
    }
}
