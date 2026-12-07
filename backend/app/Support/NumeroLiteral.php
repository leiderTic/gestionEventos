<?php

namespace App\Support;

/**
 * Números en letras para la redacción de las notas (el contenedor no tiene la extensión intl).
 */
class NumeroLiteral
{
    private const UNIDADES = ['', 'un', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez',
        'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve',
        'veinte', 'veintiún', 'veintidós', 'veintitrés', 'veinticuatro', 'veinticinco', 'veintiséis', 'veintisiete',
        'veintiocho', 'veintinueve'];
    private const DECENAS = [3 => 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];
    private const CENTENAS = [1 => 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos',
        'seiscientos', 'setecientos', 'ochocientos', 'novecientos'];

    /** Entero de 0 a 999 en letras, en forma apocopada ante sustantivo («un día», «veintiún días»). */
    public static function enLetras(int $n): string
    {
        if ($n <= 0 || $n > 999) {
            return $n === 0 ? 'cero' : (string) $n;
        }
        if ($n === 100) {
            return 'cien';
        }
        $centena = intdiv($n, 100);
        $resto = $n % 100;
        $texto = $centena ? self::CENTENAS[$centena] : '';
        if ($resto === 0) {
            return $texto;
        }
        $parte = $resto < 30
            ? self::UNIDADES[$resto]
            : self::DECENAS[intdiv($resto, 10)] . ($resto % 10 ? ' y ' . self::UNIDADES[$resto % 10] : '');
        return trim("{$texto} {$parte}");
    }

    /** «cinco (5) días hábiles», «un (1) día calendario». */
    public static function dias(int $dias, string $tipo): string
    {
        $tipoTexto = $tipo === 'habiles' ? ($dias === 1 ? 'hábil' : 'hábiles') : 'calendario';
        return self::enLetras($dias) . " ({$dias}) " . ($dias === 1 ? 'día' : 'días') . " {$tipoTexto}";
    }
}
