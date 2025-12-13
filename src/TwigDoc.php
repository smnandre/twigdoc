<?php

declare(strict_types=1);

/*
 * This file is part of the smnandre/twigdoc package.
 *
 * (c) Simon Andre <smn.andre@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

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
        if (false === $source) {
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
        if (null !== $definition) {
            (new RuntimeValidator())->validate($definition, $context);
        }
    }
}
