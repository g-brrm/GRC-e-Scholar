<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RoleUserImportTemplateExport implements FromArray, ShouldAutoSize, WithStyles
{
    /**
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $requiredHeaders
     * @param  array<int, array<int, string>>  $exampleRows
     */
    public function __construct(
        private readonly array $headers,
        private readonly array $requiredHeaders,
        private readonly array $exampleRows,
    ) {}

    /**
     * @return array<int, array<int, string>>
     */
    public function array(): array
    {
        return [
            $this->headers,
            ...$this->exampleRows,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');
        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());

        foreach ($this->headers as $columnIndex => $header) {
            $cellCoordinate = Coordinate::stringFromColumnIndex($columnIndex + 1).'1';
            $isRequired = in_array($header, $this->requiredHeaders, true);

            if ($isRequired) {
                $sheet->getStyle($cellCoordinate)->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'F8FAFC'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '0284C7'],
                    ],
                ]);
            }

            $sheet->getComment($cellCoordinate)->getText()->createTextRun(
                $isRequired ? 'Required field' : 'Optional field'
            );
        }

        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'F8FAFC'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0F172A'],
                ],
            ],
            2 => [
                'font' => [
                    'italic' => true,
                ],
            ],
            3 => [
                'font' => [
                    'italic' => true,
                ],
            ],
        ];
    }
}
