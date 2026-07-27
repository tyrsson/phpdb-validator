<?php

declare(strict_types=1);

namespace PhpDb\Validator;

use Closure;
use Laminas\Translator\TranslatorInterface;
use Laminas\Validator\Exception\InvalidArgumentException;
use PhpDb\Adapter\Adapter;
use PhpDb\Adapter\AdapterInterface;
use PhpDb\Sql\Predicate\PredicateInterface;
use PhpDb\Sql\Select;
use PhpDb\Sql\TableIdentifier;
use PhpDb\Sql\Where;

use function is_array;
use function is_scalar;
use function is_string;

/**
 * Parsed constructor options for database record validators.
 *
 * @psalm-type OptionsArgument = array{
 * adapter?: Adapter,
 * select?: string|array|Select,
 * table?: string|TableIdentifier,
 * schema?: string,
 * field?: string,
 * exclude?: array{field: string, value: scalar}|Closure|PredicateInterface|Where|string,
 * messages?: array<string, string>,
 * translator?: TranslatorInterface|null,
 * translatorTextDomain?: string|null,
 * translatorEnabled?: bool,
 * valueObscured?: bool,
 * }
 * @psalm-type ParentOptionsArgument = array{
 * messages?: array<string, string>,
 * translator?: TranslatorInterface|null,
 * translatorTextDomain?: string|null,
 * translatorEnabled?: bool,
 * valueObscured?: bool,
 * }
 *
 * @api
 */
final class Options
{
    public readonly TableIdentifier|string $table;

    public readonly array|Closure|PredicateInterface|Where|string|null $exclude;

    public function __construct(
        public readonly AdapterInterface $adapter,
        TableIdentifier|array|string $table,
        public readonly string $field,
        public readonly ?Select $select = null,
        array|Closure|PredicateInterface|Where|string|null $exclude = null,
    ) {
        $this->validateField();
        $this->table   = $this->getTableOption($table);
        $this->exclude = $this->getExcludeOption($exclude);
    }

    /**
     * @param OptionsArgument $options
     * @return array{field: string, value: scalar}|Closure|PredicateInterface|Where|string|null
     * @throws InvalidArgumentException
     */
    private function getExcludeOption(array &$options): array|Closure|PredicateInterface|Where|string|null
    {
        $exclude = $options['exclude'] ?? null;
        unset($options['exclude']);

        return match (true) {
            ! is_array($exclude) => $exclude,
            is_string($exclude['field'] ?? null) && is_scalar($exclude['value'] ?? null) => [
                'field' => $exclude['field'],
                'value' => $exclude['value'],
            ],
            default => throw new InvalidArgumentException("Exclude array must contain 'field' and 'value' keys"),
        };
    }

    /**
     * @throws InvalidArgumentException
     */
    private function getTableOption(TableIdentifier|array|string $table): TableIdentifier
    {
        $schema = null;
        if (is_array($table)) {
            $schema = $table['schema'] ?? null;
            $table  = $table['table'] ?? null;
        }

        return match (true) {
            $table instanceof TableIdentifier && null !== $schema => throw new InvalidArgumentException(
                'Schema option must not be combined with a TableIdentifier table option.',
            ),
            $table instanceof TableIdentifier => $table,
            is_string($table) && '' !== $table => new TableIdentifier($table, $schema),
            default => throw new InvalidArgumentException('Table option missing.'),
        };
    }

    /**
     * @throws InvalidArgumentException
     */
    private function validateField(): void
    {
        if ('' === $this->field) {
            throw new InvalidArgumentException('Field can not be an empty string.');
        }
    }
}
