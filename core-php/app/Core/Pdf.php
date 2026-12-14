<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Generador PDF mínimo (A4, Helvetica, multi-página) sin dependencias externas.
 * Suficiente para reportes institucionales: títulos, líneas y tablas.
 */
final class Pdf
{
    private array $pages = [];
    private string $current = '';
    private float $pageW;
    private float $pageH;
    private float $cursorY;
    private float $margin;
    private string $title;

    public function __construct(string $title, bool $landscape = false, float $margin = 36.0)
    {
        $this->title = $title;
        $this->pageW = $landscape ? 841.89 : 595.28;
        $this->pageH = $landscape ? 595.28 : 841.89;
        $this->margin = $margin;
        $this->newPage();
    }

    public function newPage(): void
    {
        if ($this->current !== '') {
            $this->pages[] = $this->current;
        }
        $this->current = '';
        $this->cursorY = $this->margin;

        $this->text($this->title, $this->margin, 18, 10, true);
        $this->text(date('d/m/Y H:i'), $this->pageW - $this->margin, 18, 8, false, 'R', 120);
        $this->line($this->margin, 28, $this->pageW - $this->margin, 28, 0.75);
        $this->cursorY = $this->margin + 6;
    }

    /** Texto en coordenadas medidas desde la esquina superior izquierda. */
    public function text(
        string $value,
        float $x,
        float $y,
        float $size = 9,
        bool $bold = false,
        string $align = 'L',
        float $width = 0
    ): void {
        $raw = $this->toWinAnsi($value);
        $textWidth = $this->textWidth($raw, $size);
        if ($align === 'R') {
            $x += $width - $textWidth;
        } elseif ($align === 'C') {
            $x += ($width - $textWidth) / 2;
        }

        $this->current .= sprintf(
            "BT /%s %.2f Tf %.2f %.2f Td (%s) Tj ET\n",
            $bold ? 'F2' : 'F1',
            $size,
            $x,
            $this->pageH - $y,
            $this->escape($raw)
        );
    }

    public function line(float $x1, float $y1, float $x2, float $y2, float $gray = 0.8): void
    {
        $this->current .= sprintf(
            "%.3f G %.3f w %.2f %.2f m %.2f %.2f l S\n",
            $gray, 0.6, $x1, $this->pageH - $y1, $x2, $this->pageH - $y2
        );
    }

    public function rect(float $x, float $y, float $w, float $h, bool $fill = false, float $gray = 0.94): void
    {
        $op = $fill ? 'f' : 'S';
        $this->current .= sprintf(
            "%.3f G %.3f g %.2f %.2f %.2f %.2f re %s\n",
            $gray, $gray, $x, $this->pageH - $y - $h, $w, $h, $op
        );
    }

    public function heading(string $value): void
    {
        $this->ensureSpace(26);
        $this->text($value, $this->margin, $this->cursorY + 10, 13, true);
        $this->cursorY += 20;
    }

    public function note(string $value): void
    {
        $this->ensureSpace(14);
        $this->text($value, $this->margin, $this->cursorY + 7, 8, false);
        $this->cursorY += 12;
    }

    public function spacer(float $height = 8): void
    {
        $this->cursorY += $height;
    }

    /** @param array<int,string> $headers @param array<int,array> $rows @param array<int,float> $widths */
    public function table(array $headers, array $rows, array $widths, float $rowH = 15): void
    {
        $total = array_sum($widths);
        $x0 = $this->margin;

        $drawHeader = function () use ($headers, $widths, $x0, $total): void {
            $this->ensureSpace(20);
            $this->rect($x0, $this->cursorY, $total, 15, true, 0.90);
            $x = $x0;
            foreach ($headers as $i => $header) {
                $w = $widths[$i] ?? 60;
                $this->text((string) $header, $x + 3, $this->cursorY + 4, 8, true, 'L', $w - 6);
                $x += $w;
            }
            $this->cursorY += 15;
        };

        $drawHeader();
        foreach ($rows as $row) {
            if ($this->cursorY + $rowH > $this->pageH - $this->margin) {
                $this->newPage();
                $drawHeader();
            }
            $x = $x0;
            foreach (array_values($row) as $i => $cell) {
                $w = $widths[$i] ?? 60;
                $align = is_numeric($cell) ? 'R' : 'L';
                $this->text((string) $cell, $x + 3, $this->cursorY + 4, 8, false, $align, $w - 6);
                $x += $w;
            }
            $this->line($x0, $this->cursorY + $rowH, $x0 + $total, $this->cursorY + $rowH, 0.88);
            $this->cursorY += $rowH;
        }
        $this->cursorY += 8;
    }

    private function ensureSpace(float $height): void
    {
        if ($this->cursorY + $height > $this->pageH - $this->margin) {
            $this->newPage();
        }
    }

    private function textWidth(string $text, float $size): float
    {
        // Aproximación suficiente para Helvetica en tablas.
        return mb_strlen($text, 'Windows-1252') * $size * 0.52;
    }

    private function toWinAnsi(string $value): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $value);
        return $converted === false ? $value : $converted;
    }

    private function escape(string $value): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    }

    /** Envía el PDF al navegador con cabeceras de descarga. */
    public function download(string $filename): never
    {
        $pdf = $this->build();
        if (!headers_sent()) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-store, no-cache, must-revalidate');
            header('Content-Length: ' . strlen($pdf));
        }
        echo $pdf;
        exit;
    }

    /** Devuelve el PDF como string (útil para guardar en storage/). */
    public function output(): string
    {
        return $this->build();
    }

    private function build(): string
    {
        $pages = $this->pages;
        $pages[] = $this->current;
        $total = count($pages);

        // Pie de página con numeración.
        foreach ($pages as $i => &$content) {
            $content .= sprintf(
                "BT /F1 7 Tf %.2f %.2f Td (Pagina %d de %d) Tj ET\n",
                $this->margin, 16, $i + 1, $total
            );
        }
        unset($content);

        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $kids = [];
        for ($i = 0; $i < $total; $i++) {
            $kids[] = (3 + $i * 2 + 1) . ' 0 R';
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $total . ' >>';

        $fontBase = 3 + $total * 2;
        $objects[$fontBase + 1] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[$fontBase + 2] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        foreach ($pages as $i => $content) {
            $pageObj = 3 + $i * 2;
            $contentObj = $pageObj + 1;
            $objects[$pageObj] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 %d 0 R /F2 %d 0 R >> >> /Contents %d 0 R >>',
                $this->pageW, $this->pageH, $fontBase + 1, $fontBase + 2, $contentObj
            );
            $objects[$contentObj] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($max + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= sprintf("trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n", $max + 1, $xrefPos);
        return $pdf;
    }
}
