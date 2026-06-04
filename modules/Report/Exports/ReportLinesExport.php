<?php

namespace Modules\Report\Exports;

use Maatwebsite\Excel\Concerns\{
    Exportable,
    FromCollection,
    ShouldAutoSize,
    WithColumnFormatting,
    WithCustomValueBinder,
    WithEvents,
    WithHeadings,
    WithMapping
};
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Events\AfterSheet;
use Modules\Shared\Traits\ExportStylesTrait;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ReportLinesExport extends DefaultValueBinder
    implements FromCollection, WithHeadings, WithMapping, WithEvents, WithCustomValueBinder, WithColumnFormatting, ShouldAutoSize
{
    use Exportable, ExportStylesTrait;

    public function __construct(
        private readonly Collection $collection,
    )
    {
        $this->resolveLatestColumn();
    }

    public function collection(): Collection
    {
        return $this->collection;
    }

    public function headings(): array
    {
        return [
            'Material',
            'Área',
            'Largura',
            'Comprimento',
            'Peso',
            'Umidade',
            'Prod. Úmido',
            'Prod. Seco',
        ];
    }

    public function map($row): array
    {
        return [
            'N/A',
            $row->area ?? 0,
            $row->width ?? 0,
            $row->height ?? 0,
            $row->weight ?? 0,
            $row->humidity ?? 0,
            $row->wet_yield ?? 0,
            $row->dry_yield ?? 0,
        ];
    }

    public function columnFormats(): array
    {
        $formats = [
            $this->getColumnLetterByHeading('Área') => NumberFormat::FORMAT_NUMBER_00,
            $this->getColumnLetterByHeading('Largura') => NumberFormat::FORMAT_NUMBER_00,
            $this->getColumnLetterByHeading('Comprimento') => NumberFormat::FORMAT_NUMBER_00,
            $this->getColumnLetterByHeading('Peso') => NumberFormat::FORMAT_NUMBER_00,
            $this->getColumnLetterByHeading('Umidade') => NumberFormat::FORMAT_NUMBER_00,
            $this->getColumnLetterByHeading('Prod. Úmido') => NumberFormat::FORMAT_NUMBER_00,
            $this->getColumnLetterByHeading('Prod. Seco') => NumberFormat::FORMAT_NUMBER_00,
        ];

        ksort($formats);

        return $formats;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $highestRow = $event->sheet->getHighestRow();
                $this->addStyles($event, $highestRow);
            },
        ];
    }

    private function addStyles(AfterSheet $event, int $highestRow): void
    {
        for ($row = 1; $row <= $highestRow; $row++) {
            if ($row === 1) {
                $this->addHeaderStyle($event, $row);
            }

            if ($row % 2 === 0) {
                $this->addZebraStyle($event, $row);
            }
        }
    }
}
