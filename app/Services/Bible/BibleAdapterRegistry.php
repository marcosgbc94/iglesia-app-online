<?php

declare(strict_types=1);

namespace App\Services\Bible;

use RuntimeException;

/**
 * Registro central de adaptadores de Biblia.
 *
 * Para soportar un nuevo formato JSON bíblico en el futuro, basta con crear una clase
 * que implemente BibleAdapterInterface y registrarla en el constructor de esta clase.
 */
final class BibleAdapterRegistry
{
    /** @var BibleAdapterInterface[] */
    private array $adapters;

    /**
     * @param BibleAdapterInterface[]|null $adapters
     */
    public function __construct(?array $adapters = null)
    {
        $this->adapters = $adapters ?? [
            new LegacyBooksAdapter(),
            new OnlyBibleFlatAdapter(),
        ];
    }

    public function resolve(array $decoded): ?BibleAdapterInterface
    {
        foreach ($this->adapters as $adapter) {
            if ($adapter->supports($decoded)) {
                return $adapter;
            }
        }
        return null;
    }

    public function normalize(array $decoded): array
    {
        $adapter = $this->resolve($decoded);
        if ($adapter === null) {
            throw new RuntimeException($this->unsupportedMessage());
        }

        return $adapter->normalize($decoded);
    }

    /**
     * Valida el JSON usando el adaptador correspondiente y retorna metadatos básicos.
     *
     * @return array{adapter: BibleAdapterInterface, books_count: int, format: string, has_titles: bool}
     */
    public function validateAndInspect(array $decoded): array
    {
        $adapter = $this->resolve($decoded);
        if ($adapter === null) {
            throw new RuntimeException($this->unsupportedMessage());
        }

        $adapter->validate($decoded);
        $normalized = $adapter->normalize($decoded);
        $booksCount = count($normalized['books'] ?? []);
        if ($booksCount === 0) {
            throw new RuntimeException('El archivo JSON de la Biblia no contiene libros válidos.');
        }

        return [
            'adapter'     => $adapter,
            'books_count' => $booksCount,
            'format'      => (string) ($normalized['meta']['format'] ?? $adapter->getFormatId()),
            'has_titles'  => (bool) ($normalized['meta']['has_titles'] ?? false),
        ];
    }

    /**
     * @return string[]
     */
    public function getSupportedLabels(): array
    {
        return array_map(
            static fn(BibleAdapterInterface $a): string => $a->getFormatLabel(),
            $this->adapters
        );
    }

    private function unsupportedMessage(): string
    {
        return 'Formato JSON de Biblia no reconocido. Formatos soportados: '
            . implode(' o ', $this->getSupportedLabels()) . '.';
    }
}
