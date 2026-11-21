<?php

namespace App\Support;

use Illuminate\Http\Response;

/**
 * Generador PDF 1.4 nativo en PHP puro (sin dependencias externas).
 * Soporta texto en español (Windows-1252), tablas paginadas, cabeceras y totales.
 */
class SimplePdfGenerator
{
    private const PAGE_WIDTH = 595.28;
    private const PAGE_HEIGHT = 841.89;
    private const MARGIN_X = 40.0;
    private const CONTENT_WIDTH = 515.28;

    public static function download(
        string $filename,
        string $titulo,
        array $lineasCabecera,
        array $columnas,
        iterable $filas,
        array $lineasTotales = []
    ): Response {
        $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($filename)) ?: 'documento.pdf';
        if (!str_ends_with(strtolower($safeFilename), '.pdf')) {
            $safeFilename .= '.pdf';
        }

        $pdf = self::render($titulo, $lineasCabecera, $columnas, $filas, $lineasTotales);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$safeFilename}\"",
            'Content-Length' => (string) strlen($pdf),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private static function render(
        string $titulo,
        array $lineasCabecera,
        array $columnas,
        iterable $filas,
        array $lineasTotales
    ): string {
        $pages = [];
        $currentStream = '';
        $y = 0.0;

        $iniciarPagina = static function (bool $primera) use (&$currentStream, &$y, $titulo, $lineasCabecera, $columnas): void {
            $currentStream = '';

            // Banda superior corporativa (verde bosque #17663f)
            $currentStream .= "0.09 0.40 0.25 rg\n";
            $currentStream .= sprintf("0 %.2f %.2f 70 re f\n", self::PAGE_HEIGHT - 70, self::PAGE_WIDTH);

            // Marca y datos de tienda
            $currentStream .= "1 1 1 rg\n";
            $currentStream .= self::textCmd('/F2', 15, self::MARGIN_X, self::PAGE_HEIGHT - 32, "D' TODO MINIMARKET S.A.C.");
            $currentStream .= "0.88 0.94 0.90 rg\n";
            $currentStream .= self::textCmd('/F1', 8.5, self::MARGIN_X, self::PAGE_HEIGHT - 49, 'RUC: 20123456789  |  Av. Sucre 890, Pueblo Libre, Lima  |  Tel: (01) 555-1234');

            // Fecha de emisión a la derecha
            $fechaEmision = 'Emitido: '.now()->format('d/m/Y H:i');
            $currentStream .= self::textCmdRight('/F1', 8.5, self::PAGE_WIDTH - self::MARGIN_X, self::PAGE_HEIGHT - 32, $fechaEmision);

            $y = self::PAGE_HEIGHT - 96;

            // Título del documento
            $currentStream .= "0.11 0.16 0.14 rg\n";
            $currentStream .= self::textCmd('/F2', 13.5, self::MARGIN_X, $y, $titulo);
            $y -= 16;

            if ($primera && $lineasCabecera !== []) {
                $boxHeight = (count($lineasCabecera) * 14) + 12;
                $currentStream .= "0.96 0.98 0.97 rg\n";
                $currentStream .= sprintf("%.2f %.2f %.2f %.2f re f\n", self::MARGIN_X, $y - $boxHeight + 10, self::CONTENT_WIDTH, $boxHeight);
                $currentStream .= "0.84 0.89 0.86 RG\n0.6 w\n";
                $currentStream .= sprintf("%.2f %.2f %.2f %.2f re S\n", self::MARGIN_X, $y - $boxHeight + 10, self::CONTENT_WIDTH, $boxHeight);
                $currentStream .= "0.09 0.40 0.25 rg\n";
                $currentStream .= sprintf("%.2f %.2f 3 %.2f re f\n", self::MARGIN_X, $y - $boxHeight + 10, $boxHeight);

                $currentStream .= "0.24 0.30 0.27 rg\n";
                $y -= 3;
                foreach ($lineasCabecera as $linea) {
                    $currentStream .= self::textCmd('/F1', 8.8, self::MARGIN_X + 10, $y, (string) $linea);
                    $y -= 14;
                }
                $y -= 6;
            } else {
                $y -= 4;
                $currentStream .= "0.85 0.89 0.86 RG\n0.7 w\n";
                $currentStream .= sprintf("%.2f %.2f m %.2f %.2f l S\n", self::MARGIN_X, $y, self::PAGE_WIDTH - self::MARGIN_X, $y);
                $y -= 14;
            }

            // Cabecera de tabla
            if ($columnas !== []) {
                $currentStream .= "0.90 0.94 0.92 rg\n";
                $currentStream .= sprintf("%.2f %.2f %.2f 21 re f\n", self::MARGIN_X, $y - 6, self::CONTENT_WIDTH);
                $currentStream .= "0.75 0.82 0.78 RG\n0.6 w\n";
                $currentStream .= sprintf("%.2f %.2f m %.2f %.2f l S\n", self::MARGIN_X, $y - 6, self::PAGE_WIDTH - self::MARGIN_X, $y - 6);
                $currentStream .= "0.14 0.24 0.19 rg\n";

                $x = self::MARGIN_X;
                foreach ($columnas as $col) {
                    $w = (float) ($col['width'] ?? 80);
                    $align = $col['align'] ?? 'left';
                    $label = (string) ($col['label'] ?? '');
                    if ($align === 'right') {
                        $currentStream .= self::textCmdRight('/F2', 8.5, $x + $w - 4, $y + 2, $label);
                    } else {
                        $currentStream .= self::textCmd('/F2', 8.5, $x + 4, $y + 2, $label);
                    }
                    $x += $w;
                }

                $y -= 20;
            }
        };

        $iniciarPagina(true);

        $rowIndex = 0;
        foreach ($filas as $fila) {
            if ($y < 80) {
                $pages[] = $currentStream;
                $iniciarPagina(false);
            }

            if ($rowIndex % 2 === 1) {
                $currentStream .= "0.975 0.985 0.978 rg\n";
                $currentStream .= sprintf("%.2f %.2f %.2f 17 re f\n", self::MARGIN_X, $y - 4, self::CONTENT_WIDTH);
            }

            $currentStream .= "0.15 0.20 0.18 rg\n";
            $x = self::MARGIN_X;
            foreach ($columnas as $idx => $col) {
                $w = (float) ($col['width'] ?? 80);
                $align = $col['align'] ?? 'left';
                $raw = (string) ($fila[$idx] ?? '');
                $maxChars = max(4, (int) floor(($w - 8) / 4.7));
                $texto = self::truncar($raw, $maxChars);

                if ($align === 'right') {
                    $currentStream .= self::textCmdRight('/F1', 8.5, $x + $w - 4, $y + 1, $texto);
                } else {
                    $currentStream .= self::textCmd('/F1', 8.5, $x + 4, $y + 1, $texto);
                }
                $x += $w;
            }

            $currentStream .= "0.91 0.93 0.92 RG\n0.4 w\n";
            $currentStream .= sprintf("%.2f %.2f m %.2f %.2f l S\n", self::MARGIN_X, $y - 4, self::PAGE_WIDTH - self::MARGIN_X, $y - 4);

            $y -= 17;
            $rowIndex++;
        }

        if ($rowIndex === 0) {
            $currentStream .= "0.42 0.48 0.45 rg\n";
            $currentStream .= self::textCmd('/F1', 9.5, self::MARGIN_X + 4, $y, 'Sin registros para mostrar.');
            $y -= 20;
        }

        // Bloque de totales en la última página
        if ($lineasTotales !== []) {
            $alturaTotales = (count($lineasTotales) * 16) + 24;
            if ($y - $alturaTotales < 55) {
                $pages[] = $currentStream;
                $iniciarPagina(false);
            }

            $y -= 10;
            $boxX = self::PAGE_WIDTH - self::MARGIN_X - 235;
            $boxW = 235;
            $boxH = (count($lineasTotales) * 16) + 14;

            $currentStream .= "0.95 0.97 0.96 rg\n";
            $currentStream .= sprintf("%.2f %.2f %.2f %.2f re f\n", $boxX, $y - $boxH + 12, $boxW, $boxH);
            $currentStream .= "0.80 0.86 0.83 RG\n0.7 w\n";
            $currentStream .= sprintf("%.2f %.2f %.2f %.2f re S\n", $boxX, $y - $boxH + 12, $boxW, $boxH);
            $currentStream .= "0.09 0.40 0.25 rg\n";
            $currentStream .= sprintf("%.2f %.2f 3 %.2f re f\n", $boxX, $y - $boxH + 12, $boxH);

            $totalCount = count($lineasTotales);
            foreach ($lineasTotales as $i => $linea) {
                $esUltima = ($i === $totalCount - 1);
                if ($esUltima) {
                    $currentStream .= "0.09 0.40 0.25 rg\n";
                    $currentStream .= self::textCmdRight('/F2', 10.5, $boxX + $boxW - 10, $y - 2, (string) $linea);
                } else {
                    $currentStream .= "0.22 0.28 0.25 rg\n";
                    $currentStream .= self::textCmdRight('/F1', 9, $boxX + $boxW - 10, $y - 2, (string) $linea);
                }
                $y -= 16;
            }
        }

        $pages[] = $currentStream;

        // Agregar pie de página a todas las páginas con numeración total
        $totalPages = count($pages);
        foreach ($pages as $idx => &$stream) {
            $numPag = $idx + 1;
            $stream .= "0.85 0.89 0.86 RG\n0.5 w\n";
            $stream .= sprintf("%.2f 42 m %.2f 42 l S\n", self::MARGIN_X, self::PAGE_WIDTH - self::MARGIN_X);
            $stream .= "0.45 0.50 0.47 rg\n";
            $stream .= self::textCmd('/F1', 8, self::MARGIN_X, 28, "Documento generado por D' Todo Minimarket · Hora de Lima");
            $stream .= self::textCmdRight('/F1', 8, self::PAGE_WIDTH - self::MARGIN_X, 28, "Página {$numPag} de {$totalPages}");
        }
        unset($stream);

        return self::buildPdfBinary($pages);
    }

    private static function buildPdfBinary(array $pageStreams): string
    {
        // Objetos fijos:
        // 1: Catalog
        // 2: Pages
        // 3: Font F1 (Helvetica)
        // 4: Font F2 (Helvetica-Bold)
        // Luego por cada página: Page object + Content stream object
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $pageRefs = [];
        $nextId = 5;

        foreach ($pageStreams as $stream) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageRefs[] = "{$pageId} 0 R";

            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>";
            $len = strlen($stream);
            $objects[$contentId] = "<< /Length {$len} >>\nstream\n{$stream}endstream";
        }

        $kids = implode(' ', $pageRefs);
        $count = count($pageRefs);
        $objects[2] = "<< /Type /Pages /Kids [{$kids}] /Count {$count} >>";

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjs = count($objects) + 1;

        $pdf .= "xref\n0 {$totalObjs}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjs; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjs} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private static function textCmd(string $font, float $size, float $x, float $y, string $text): string
    {
        $encoded = self::encodeText($text);

        return sprintf("BT %s %.2f Tf %.2f %.2f Td (%s) Tj ET\n", $font, $size, $x, $y, $encoded);
    }

    private static function textCmdRight(string $font, float $size, float $rightX, float $y, string $text): string
    {
        $width = self::estimateWidth($text, $size);
        $x = max(self::MARGIN_X, $rightX - $width);

        return self::textCmd($font, $size, $x, $y, $text);
    }

    private static function estimateWidth(string $text, float $size): float
    {
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $units = 0.0;
        foreach ($chars as $ch) {
            if ($ch === ' ' || $ch === 'i' || $ch === 'l' || $ch === '.' || $ch === ',' || $ch === ':') {
                $units += 0.28;
            } elseif ($ch === 'I' || $ch === 'j' || $ch === 't' || $ch === 'r' || $ch === 'f' || $ch === '-') {
                $units += 0.34;
            } elseif ($ch === 'M' || $ch === 'W' || $ch === 'm' || $ch === 'w') {
                $units += 0.78;
            } elseif (preg_match('/[A-ZÁÉÍÓÚÑ]/u', $ch)) {
                $units += 0.65;
            } elseif (preg_match('/[0-9]/', $ch)) {
                $units += 0.556;
            } else {
                $units += 0.50;
            }
        }

        return $units * $size;
    }

    private static function truncar(string $text, int $maxChars): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        if (mb_strlen($clean) <= $maxChars) {
            return $clean;
        }

        return mb_substr($clean, 0, max(1, $maxChars - 3)).'...';
    }

    private static function encodeText(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
    }
}
