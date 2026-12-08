<?php

declare(strict_types=1);

namespace DiamondsNetwork\MenuCardBundle\Renderer;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

/**
 * Loads the rows of a "*_translation" table for one additional language.
 * German (the default language) lives on the base tables, so nothing is loaded for it.
 */
class TranslationLoader
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $defaultLanguage,
    ) {
    }

    public function normalize(string $locale): string
    {
        return strtolower(preg_split('/[-_]/', $locale)[0] ?? '');
    }

    public function isDefault(string $language): bool
    {
        return $language === $this->defaultLanguage;
    }

    /**
     * @param list<int|string> $parentIds
     * @param list<string>     $columns   trusted column names of the translation table
     *
     * @return array<int, array<string, mixed>> translation rows indexed by parent id
     */
    public function load(string $table, array $parentIds, string $language, array $columns): array
    {
        if (!$parentIds || $this->isDefault($language)) {
            return [];
        }

        $rows = $this->connection->fetchAllAssociative(
            sprintf('SELECT pid, %s FROM %s WHERE language = ? AND pid IN (?)', implode(', ', $columns), $table),
            [$language, array_map('intval', $parentIds)],
            [ParameterType::STRING, ArrayParameterType::INTEGER],
        );

        $translations = [];

        foreach ($rows as $row) {
            $translations[(int) $row['pid']] = $row;
        }

        return $translations;
    }

    /**
     * Use the translation if it has content, otherwise fall back to the default language.
     */
    public static function pick(mixed $translated, mixed $fallback): string
    {
        $translated = trim((string) $translated);

        return '' !== $translated ? $translated : trim((string) $fallback);
    }
}
