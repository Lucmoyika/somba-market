<?php

namespace App\Catalog;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use JsonException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReadException;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use RuntimeException;

class CatalogImportParser
{
    private const MAX_ROWS = 500;

    /**
     * @return array{format: string, rows: array<int, array<string, mixed>>}
     */
    public function parse(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $rows = match ($extension) {
            'csv', 'txt' => $this->parseCsv($file->getRealPath()),
            'json' => $this->parseJson($file->getRealPath()),
            'xlsx' => $this->parseSpreadsheet($file->getRealPath()),
            default => throw ValidationException::withMessages([
                'file' => __('Upload a CSV, XLSX or JSON catalog file.'),
            ]),
        };

        if (count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages([
                'file' => __('A catalog import cannot contain more than :count rows.', ['count' => self::MAX_ROWS]),
            ]);
        }

        return [
            'format' => $extension === 'txt' ? 'csv' : $extension,
            'rows' => $rows,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Unable to read the uploaded catalog file.');
        }

        try {
            $headers = fgetcsv($handle, null, ',', '"', '\\');
            if (! is_array($headers)) {
                throw ValidationException::withMessages(['file' => __('The catalog file is empty.')]);
            }

            $rows = [];
            $rowNumber = 1;
            while (($values = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
                $rowNumber++;
                if ($this->isEmptyRow($values)) {
                    continue;
                }

                $rows[] = $this->normalizeRow($headers, $values, $rowNumber);
                if (count($rows) > self::MAX_ROWS) {
                    throw ValidationException::withMessages([
                        'file' => __('A catalog import cannot contain more than :count rows.', ['count' => self::MAX_ROWS]),
                    ]);
                }
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseJson(string $path): array
    {
        try {
            $contents = file_get_contents($path);
            $decoded = json_decode($contents === false ? '' : $contents, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw ValidationException::withMessages(['file' => __('The JSON catalog file is invalid.')]);
        }

        $rows = is_array($decoded) && array_is_list($decoded)
            ? $decoded
            : (is_array($decoded) && is_array($decoded['products'] ?? null) ? $decoded['products'] : null);

        if (! is_array($rows) || $rows === []) {
            throw ValidationException::withMessages([
                'file' => __('JSON must be a non-empty array of product objects or an object containing a products array.'),
            ]);
        }
        if (count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages([
                'file' => __('A catalog import cannot contain more than :count rows.', ['count' => self::MAX_ROWS]),
            ]);
        }

        return array_map(
            fn ($row, $index) => is_array($row)
                ? $this->normalizeObject($row, $index + 1)
                : ['row_number' => $index + 1, 'data' => [], 'errors' => [__('Each JSON row must be an object.')]],
            array_values($rows),
            array_keys(array_values($rows)),
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseSpreadsheet(string $path): array
    {
        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $rowLimit = new class implements IReadFilter
            {
                public bool $exceededLimit = false;

                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    if ($row > 501) {
                        $this->exceededLimit = true;
                    }

                    return $row <= 501;
                }
            };
            $reader->setReadFilter($rowLimit);
            $sheetRows = $reader->load($path)->getActiveSheet()->toArray(null, false, false, false);
        } catch (SpreadsheetReadException $exception) {
            throw ValidationException::withMessages(['file' => __('The XLSX catalog file could not be read.')]);
        }

        if ($rowLimit->exceededLimit) {
            throw ValidationException::withMessages([
                'file' => __('A catalog import cannot contain more than :count rows.', ['count' => self::MAX_ROWS]),
            ]);
        }
        if ($sheetRows === []) {
            throw ValidationException::withMessages(['file' => __('The catalog file is empty.')]);
        }

        $headers = array_shift($sheetRows);

        return collect($sheetRows)
            ->values()
            ->map(function (array $values, int $index) use ($headers): ?array {
                if ($this->isEmptyRow($values)) {
                    return null;
                }

                return $this->normalizeRow($headers, $values, $index + 2);
            })
            ->filter()
            ->all();
    }

    /**
     * @param  array<int, mixed>  $headers
     * @param  array<int, mixed>  $values
     * @return array<string, mixed>
     */
    private function normalizeRow(array $headers, array $values, int $rowNumber): array
    {
        $data = [];
        foreach ($headers as $index => $header) {
            $key = strtolower(trim(str_replace("\xEF\xBB\xBF", '', (string) $header)));
            if ($key !== '') {
                $data[$key] = is_scalar($values[$index] ?? null) ? trim((string) ($values[$index] ?? '')) : '';
            }
        }

        return $this->normalizeObject($data, $rowNumber);
    }

    /**
     * @param  array<string|int, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeObject(array $data, int $rowNumber): array
    {
        $normalized = [];
        foreach (['name', 'slug', 'description', 'sku', 'price', 'currency', 'stock', 'category_slug'] as $field) {
            $normalized[$field] = is_scalar($data[$field] ?? null)
                ? trim((string) ($data[$field] ?? ''))
                : '';
        }

        return ['row_number' => $rowNumber, 'data' => $normalized, 'errors' => []];
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function isEmptyRow(array $values): bool
    {
        return collect($values)->every(fn ($value) => $value === null || trim((string) $value) === '');
    }
}
