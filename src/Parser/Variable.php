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

final readonly class Variable
{
    public function __construct(
        public string $name,
        public string $type,
        public bool $required = true,
        public ?string $description = null,
    ) {
    }
}
