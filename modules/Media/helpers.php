<?php

if (! function_exists('format_bytes')) {
    /**
     * Formata um valor em bytes para uma representação legível (ex.: KB, MB, GB).
     *
     * @param int|float $bytes O tamanho em bytes a ser formatado.
     * @param int $precision A precisão decimal para o valor formatado (padrão: 1).
     * @param bool $useBinary Define se o cálculo deve usar base binária (1024) ou decimal (1000) (padrão: true).
     * @return string O tamanho formatado como string legível.
     *
     * @throws \InvalidArgumentException Se o valor de bytes for negativo.
     *
     * @example
     * format_bytes(1024); // Retorna "1.0 KB"
     * format_bytes(1048576); // Retorna "1.0 MB"
     * format_bytes(1073741824, 2); // Retorna "1.00 GB"
     * format_bytes(1000, 1, false); // Retorna "1.0 kB" (base decimal)
     */
    function format_bytes(int|float $bytes, int $precision = 1, bool $useBinary = true): string
    {
        return app(\Modules\Media\Utils\FileSizeFormatter::class, get_defined_vars())->format();
    }
}
