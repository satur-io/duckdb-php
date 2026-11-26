<?php

declare(strict_types=1);

namespace Saturio\DuckDB\Result;

use Saturio\DuckDB\FFI\DuckDB;
use Saturio\DuckDB\Native\FFI\CData as NativeCData;

class ListVector implements NestedTypeVector
{
    use ValidityTrait;
    private array $children;

    public function __construct(
        private readonly DuckDB $ffi,
        private readonly NativeCData $vector,
        private readonly int $rows,
    ) {
        $listEntry = $this->ffi->cast(
            'duckdb_list_entry *',
            $this->ffi->vectorGetData($this->vector),
        );

        // Entries of NULL lists are uninitialised, so size the child from DuckDB, not from the entries.
        $vector = new Vector(
            $this->ffi,
            $this->ffi->listVectorGetChild($this->vector),
            $this->ffi->listVectorGetSize($this->vector),
            null,
        );

        $childValidity = $vector->getValidity();
        $values = [];
        foreach ($vector->getDataGenerator() as $childIndex => $value) {
            $values[] = $this->rowIsValid($childValidity, $childIndex) ? $value : null;
        }

        $validity = $this->ffi->vectorGetValidity($this->vector);
        for ($i = 0; $i < $this->rows; ++$i) {
            $this->children[] = $this->rowIsValid($validity, $i)
                ? array_slice($values, $listEntry[$i]->offset, $listEntry[$i]->length)
                : [];
        }
    }

    public function getChildren(int $rowIndex): array
    {
        return $this->children[$rowIndex] ?? [];
    }
}
