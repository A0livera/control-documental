<?php

namespace App\Support;

/** PDF mínimo de una página, para los datos ficticios y la demostración. */
class PdfDeEjemplo
{
    public static function crear(string $titulo, string $texto): string
    {
        $pagina = 'BT /F1 22 Tf 60 760 Td ('.self::escapar($titulo).') Tj ET '
            .'BT /F1 12 Tf 60 725 Td ('.self::escapar($texto).') Tj ET';

        $objetos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($pagina)." >>\nstream\n{$pagina}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];

        $pdf = "%PDF-1.4\n";
        $indice = "0000000000 65535 f \n";

        foreach ($objetos as $i => $objeto) {
            $indice .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($i + 1)." 0 obj\n{$objeto}\nendobj\n";
        }

        $total = count($objetos) + 1;

        return $pdf."xref\n0 {$total}\n{$indice}trailer\n<< /Size {$total} /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }

    private static function escapar(string $texto): string
    {
        return addcslashes(mb_convert_encoding($texto, 'Windows-1252', 'UTF-8'), '()\\');
    }
}
