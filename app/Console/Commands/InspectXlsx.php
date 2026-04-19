<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class InspectXlsx extends Command
{
    protected $signature = 'import:inspect {file : Path to the XLSX file}';
    protected $description = 'Inspect an XLSX file to show headers, sample rows, and images';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (!file_exists($path)) {
            $this->error("File not found: {$path}");
            return 1;
        }

        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();

        $this->info("Sheet name: " . $sheet->getTitle());
        $this->info("Highest row: " . $sheet->getHighestRow());
        $this->info("Highest column: " . $sheet->getHighestColumn());
        $this->newLine();

        // Show headers (row 1)
        $headers = [];
        $highestCol = $sheet->getHighestColumn();
        $highestColIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestCol);

        for ($col = 1; $col <= $highestColIndex; $col++) {
            $cellValue = $sheet->getCellByColumnAndRow($col, 1)->getValue();
            $headers[$col] = $cellValue;
            $this->info("Column {$col}: \"{$cellValue}\"");
        }

        $this->newLine();
        $this->info("--- First 3 data rows ---");

        for ($row = 2; $row <= min(4, $sheet->getHighestRow()); $row++) {
            $this->newLine();
            $this->info("Row {$row}:");
            for ($col = 1; $col <= $highestColIndex; $col++) {
                $cell = $sheet->getCellByColumnAndRow($col, $row);
                $value = $cell->getValue();
                $header = $headers[$col] ?? "Col{$col}";
                $this->line("  [{$header}] => " . json_encode($value, JSON_UNESCAPED_UNICODE));
            }
        }

        // Check for images
        $drawings = $sheet->getDrawingCollection();
        $this->newLine();
        $this->info("--- Images ---");
        $this->info("Total drawings/images: " . count($drawings));

        foreach ($drawings as $i => $drawing) {
            if ($i >= 3) {
                $this->info("... and " . (count($drawings) - 3) . " more images");
                break;
            }
            $this->line("  Image {$i}: cell={$drawing->getCoordinates()}, name={$drawing->getName()}, desc={$drawing->getDescription()}");
            if (method_exists($drawing, 'getPath')) {
                $this->line("    path={$drawing->getPath()}");
            }
        }

        return 0;
    }
}
