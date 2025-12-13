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

namespace TwigDoc\Parser;

final readonly class TemplateDefinition
{
    /**
     * @param array<string, Variable> $variables
     */
    public function __construct(
        public string $path,
        public array $variables = [],
        public ?string $description = null,
    ) {
    }
}
