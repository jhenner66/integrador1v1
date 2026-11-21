<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvSafe
{
    /**
     * Neutraliza inyección de fórmulas en hojas de cálculo (Excel / LibreOffice / Google Sheets).
     */
    public static function sanitizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'Sí' : 'No';
        }

        $str = (string) $value;

        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * Emite una respuesta CSV UTF-8 con BOM segura para descargar.
     */
    public static function streamCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($filename)) ?: 'reporte.csv';

        $responseHeaders = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$safeFilename}\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ];

        $callback = static function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para que Excel reconozca tildes y la letra ñ
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, array_map([self::class, 'sanitizeCell'], $headers), ',', '"', '\\');

            foreach ($rows as $row) {
                fputcsv($handle, array_map([self::class, 'sanitizeCell'], $row), ',', '"', '\\');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $responseHeaders);
    }
}
