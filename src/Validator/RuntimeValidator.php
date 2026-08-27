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

namespace TwigDoc\Validator;

use TwigDoc\Parser\TemplateDefinition;
use TwigDoc\Parser\Variable;

final class RuntimeValidator
{
    /**
     * @param array<string, mixed> $context
     */
    public function validate(TemplateDefinition $definition, array $context): void
    {
        foreach ($definition->variables as $variable) {
            $this->validateVariable($variable, $context, $definition->path);
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    private function validateVariable(Variable $variable, array $context, string $templatePath): void
    {
        $name = $variable->name;
        $exists = array_key_exists($name, $context);

        // Check if required variable is missing
        if ($variable->required && !$exists) {
            throw new \RuntimeException(sprintf('Required variable "$%s" (type: %s) is missing in template "%s"', $name, $variable->type, $templatePath));
        }

        // Skip validation if variable doesn't exist and is optional
        if (!$exists) {
            return;
        }

        $value = $context[$name];

        if (null === $value) {
            // Null is allowed for optional variables, never for required ones.
            if (!$variable->required) {
                return;
            }

            throw new \RuntimeException(sprintf('Required variable "$%s" (type: %s) is null in template "%s"', $name, $variable->type, $templatePath));
        }

        // Type validation
        $this->validateType($variable, $value, $templatePath);
    }

    private function validateType(Variable $variable, mixed $value, string $templatePath): void
    {
        $type = $variable->type;
        $name = $variable->name;

        // Handle array types like Product[]
        if (str_ends_with($type, '[]')) {
            if (!is_array($value)) {
                throw new \RuntimeException(sprintf('Variable "$%s" should be array but got %s in template "%s"', $name, get_debug_type($value), $templatePath));
            }

            return;
        }

        // Basic type checking
        $valid = match ($type) {
            'string' => is_string($value),
            'int', 'integer' => is_int($value),
            'float', 'double' => is_float($value),
            'bool', 'boolean' => is_bool($value),
            // Type names used by the Twig "types" tag.
            'number' => is_int($value) || is_float($value),
            'iterable' => is_iterable($value),
            'array' => is_array($value),
            'object' => is_object($value),
            'mixed' => true,
            default => $this->validateObjectType($type, $value),
        };

        if (!$valid) {
            throw new \RuntimeException(sprintf('Variable "$%s" should be of type %s but got %s in template "%s"', $name, $type, get_debug_type($value), $templatePath));
        }
    }

    private function validateObjectType(string $type, mixed $value): bool
    {
        // For class types, check if value is instance of that class
        if (class_exists($type) || interface_exists($type)) {
            return $value instanceof $type;
        }

        // For unknown types, just check if it's an object
        return is_object($value);
    }
}
