<?php

namespace Modules\Media\Utils;

class FileSizeFormatter
{
    protected int|float $bytes;
    protected int $precision;
    protected bool $useBinary;

    public function __construct(int|float $bytes, int $precision = 1, bool $useBinary = true)
    {
        $this->bytes = $bytes;
        $this->precision = $precision;
        $this->useBinary = $useBinary;
    }

    public static function fromBytes(int|float $bytes, int $precision = 1, bool $useBinary = true): self
    {
        return new self($bytes, $precision, $useBinary);
    }

    public function format(): string
    {
        if ($this->bytes < 0) {
            throw new \InvalidArgumentException('Tamanho de arquivo inválido.');
        }

        $units = $this->useBinary
            ? ['bytes', 'KB', 'MB', 'GB', 'TB', 'PB']
            : ['bytes', 'kB', 'MB', 'GB', 'TB', 'PB'];

        $base = $this->useBinary ? 1024 : 1000;
        $size = $this->bytes;

        if ($size < $base) {
            return $size . ' bytes';
        }

        $i = floor(log($size, $base));

        $factor = pow(10, $this->precision);
        $formattedSize = ceil(($size / pow($base, $i)) * $factor) / $factor;

        return number_format($formattedSize, $this->precision) . ' ' . $units[$i];
    }
}
