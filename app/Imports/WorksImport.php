<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithLimit;

/**
 * Lectura del CSV de obras (CsvWorkImportService). Solo lee, con Excel::toCollection(): validar y crear
 * es cosa del servicio. En Laravel Excel 4 toda importación implementa Import (sin métodos).
 *
 * - Primera fila = cabeceras. Laravel Excel las pasa a slug: «Título ES» → «titulo_es».
 * - Separador «,» o «;» (el Excel en español guarda con «;»): se detecta en la primera línea.
 * - Lee una fila más del máximo, para poder avisar de que sobran.
 */
class WorksImport implements Import, WithHeadingRow, SkipsEmptyRows, WithCustomCsvSettings, WithLimit
{
    public function __construct(private readonly string $delimiter, private readonly int $limit) {}

    /** «,» salvo que la cabecera tenga más «;» */
    public static function delimiterOf(string $path): string
    {
        $handle = fopen($path, 'r');
        $first = $handle ? (string) fgets($handle) : '';

        if ($handle) {
            fclose($handle);
        }

        return substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
    }

    public function getCsvSettings(): array
    {
        return [
            'delimiter'      => $this->delimiter,
            'input_encoding' => 'UTF-8',
        ];
    }

    public function limit(): int
    {
        return $this->limit + 1;
    }
}
