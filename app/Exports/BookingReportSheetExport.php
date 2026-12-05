<?php

namespace App\Exports;

use App\Support\ReportExportLayout;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\DefaultValueBinder;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BookingReportSheetExport extends DefaultValueBinder implements FromArray, WithColumnWidths, WithCustomValueBinder, WithDrawings, WithEvents, WithStyles, WithTitle
{
    /**
     * @param  array<string, mixed>  $report
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, string|int|float|null>>  $rows
     * @param  array<int, int>  $columnWidths
     */
    public function __construct(
        private string $sheetTitle,
        private array $report,
        private array $headings,
        private array $rows,
        private array $columnWidths,
        private string $companyName,
        private string $preparedBy,
        private array $moneyColumns = [],
        private array $refundColumns = [],
        private ?array $totals = null,
        private ?array $summaryLine = null
    ) {}

    /**
     * @return array<int, array<int, string|int|float|null>>
     */
    public function array(): array
    {
        $subtitle = implode(' | ', [
            'Period: '.ucfirst($this->report['period']),
            'Year: '.$this->report['selectedYear'],
            'Quarter: '.$this->report['selectedQuarter'],
            'House: '.$this->report['selectedHouseName'],
            'Generated: '.$this->report['generatedAt'],
        ]);
        $rows = [
            [null],
            [$this->companyName],
            [ReportExportLayout::title($this->sheetTitle, $this->report['fromDate'], $this->report['toDate'])],
            [$subtitle],
            $this->summaryLine ?? [null],
            $this->headings,
            ...$this->rows,
        ];

        if ($this->totals !== null) {
            $rows[] = $this->totals;
        }

        $rows[] = ['Prepared By'];
        $rows[] = [$this->preparedBy];

        return $rows;
    }

    public function drawings(): Drawing
    {
        $drawing = new Drawing;
        $drawing->setName('MCTBS logo');
        $drawing->setDescription('MCTBS company logo');
        $drawing->setPath(public_path('img/mctbs-icon-512.png'));
        $drawing->setHeight(54);
        $drawing->setOffsetY(2);

        $logoWidth = 54;
        $columnWidths = array_map(fn (int $width): int => ($width * 7) + 5, $this->columnWidths);
        $logoLeft = (array_sum($columnWidths) - $logoWidth) / 2;
        $columnLeft = 0;

        foreach ($columnWidths as $index => $width) {
            if ($logoLeft < $columnLeft + $width) {
                $drawing->setCoordinates(chr(65 + $index).'1');
                $drawing->setOffsetX((int) round($logoLeft - $columnLeft));

                break;
            }

            $columnLeft += $width;
        }

        return $drawing;
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        $widths = [];

        foreach ($this->columnWidths as $index => $width) {
            $widths[chr(65 + $index)] = $width;
        }

        return $widths;
    }

    /**
     * @return array<string|int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $lastColumn = chr(64 + count($this->headings));
        $dataLastRow = 6 + count($this->rows);
        $lastTableRow = $dataLastRow + ($this->totals === null ? 0 : 1);
        $preparedByLabelRow = $lastTableRow + 1;
        $preparedByRow = $preparedByLabelRow + 1;
        $styles = [
            'A2:'.$lastColumn.'2' => [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '6B3A14']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
            'A3:'.$lastColumn.'3' => [
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '6B3A14']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
            'A4:'.$lastColumn.'4' => [
                'font' => ['italic' => true, 'color' => ['rgb' => '666666']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
            'A6:'.$lastColumn.'6' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '6B3A14']],
            ],
            'A'.$preparedByLabelRow.':'.$lastColumn.$preparedByLabelRow => [
                'font' => ['bold' => true, 'color' => ['rgb' => '6B3A14']],
            ],
            'A'.$preparedByRow.':'.$lastColumn.$preparedByRow => [
                'font' => ['italic' => true],
            ],
        ];

        if ($this->summaryLine !== null) {
            $styles['A5:'.$lastColumn.'5'] = [
                'font' => ['size' => 9, 'color' => ['rgb' => 'C00000']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ];
        }

        if ($this->totals !== null) {
            $styles[$lastTableRow] = [
                'font' => ['bold' => true],
                'borders' => ['top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '6B3A14']]],
            ];
        }

        foreach ($this->moneyColumns as $columnIndex) {
            $column = chr(64 + $columnIndex);
            $styles[$column.'7:'.$column.$lastTableRow] = [
                'numberFormat' => ['formatCode' => '"₱"#,##0.00;[Red]-"₱"#,##0.00'],
            ];
        }

        foreach ($this->refundColumns as $columnIndex) {
            $column = chr(64 + $columnIndex);
            $styles[$column.'7:'.$column.$lastTableRow]['font'] = ['color' => ['rgb' => 'C00000']];
        }

        return $styles;
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastColumn = chr(64 + count($this->headings));
                $lastDataRow = 6 + count($this->rows);
                $lastTableRow = $lastDataRow + ($this->totals === null ? 0 : 1);
                $preparedByLabelRow = $lastTableRow + 1;
                $preparedByRow = $preparedByLabelRow + 1;
                $sheet->mergeCells('A2:'.$lastColumn.'2');
                $sheet->mergeCells('A3:'.$lastColumn.'3');
                $sheet->mergeCells('A4:'.$lastColumn.'4');
                $sheet->mergeCells('A5:'.$lastColumn.'5');
                $sheet->mergeCells('A'.$preparedByLabelRow.':'.$lastColumn.$preparedByLabelRow);
                $sheet->mergeCells('A'.$preparedByRow.':'.$lastColumn.$preparedByRow);
                $sheet->freezePane('A7');
                $sheet->getRowDimension(1)->setRowHeight(58);
                $sheet->getRowDimension(2)->setRowHeight(24);
                $sheet->getRowDimension(3)->setRowHeight(28);
                $sheet->getRowDimension(4)->setRowHeight(22);
                $sheet->getRowDimension(5)->setRowHeight(20);
                $sheet->getRowDimension(6)->setRowHeight(32);
                $sheet->getStyle('A6:'.$lastColumn.$lastDataRow)
                    ->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);
                $sheet->getStyle('A'.$preparedByLabelRow.':'.$lastColumn.$preparedByRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $pageSetup = $sheet->getPageSetup();
                $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
                $pageSetup->setFitToWidth(1);
                $pageSetup->setFitToHeight(0);
                $pageSetup->setFitToPage(true);
                $pageSetup->setRowsToRepeatAtTopByStartAndEnd(1, 6);
                $pageSetup->setPrintArea('A1:'.$lastColumn.$preparedByRow);
                $sheet->getPageMargins()
                    ->setTop(0.35)
                    ->setBottom(0.35)
                    ->setLeft(0.25)
                    ->setRight(0.25);

                foreach ($this->moneyColumns as $columnIndex) {
                    $column = chr(64 + $columnIndex);

                    for ($row = 7; $row <= $lastTableRow; $row++) {
                        $cell = $sheet->getCell($column.$row);

                        if (is_numeric($cell->getValue())) {
                            $cell->setValueExplicit((float) $cell->getValue(), DataType::TYPE_NUMERIC);
                        }
                    }
                }

                if ($this->rows !== []) {
                    $sheet->setAutoFilter('A6:'.$lastColumn.$lastDataRow);
                }
            },
        ];
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        $isMoneyCell = ($cell->getRow() >= 7 && in_array(ord($cell->getColumn()) - 64, $this->moneyColumns, true))
            || ($this->summaryLine !== null && $cell->getCoordinate() === 'A5');

        if ($isMoneyCell && is_numeric($value)) {
            $cell->setValueExplicit((float) $value, DataType::TYPE_NUMERIC);

            return true;
        }

        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
