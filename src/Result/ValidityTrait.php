<?php

declare(strict_types=1);

namespace Saturio\DuckDB\Result;

use Saturio\DuckDB\Native\FFI\CData as NativeCData;

trait ValidityTrait
{
    protected function rowIsValid(?NativeCData $validity, int $index): bool
    {
        if (null === $validity) {
            return true;
        }

        return 8 === PHP_INT_SIZE
            ? $this->newValid($validity, $index)
            : $this->ffi->validityRowIsValid($validity, $index);
    }

    protected function newValid(?NativeCData $validity, int $index): bool
    {
        // Each 64-bit word holds one validity bit per row.
        return null === $validity || 0 !== ($validity[$index >> 6] & (1 << ($index & 63)));
    }
}
