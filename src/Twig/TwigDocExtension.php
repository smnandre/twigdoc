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

namespace TwigDoc\Twig;

use Twig\Extension\AbstractExtension;

final class TwigDocExtension extends AbstractExtension
{
    public function __construct(
        private readonly bool $validate = true,
    ) {
    }

    public function getNodeVisitors(): array
    {
        return $this->validate ? [new NodeVisitor()] : [];
    }
}
