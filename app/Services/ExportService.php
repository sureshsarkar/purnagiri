<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/** CSV / XLSX / PDF writers shared by every report. Callers MUST authorise + scope the rows first. */
class ExportService
{
    /** Neutralise spreadsheet formula injection. */
    public static function safe(mixed $v): mixed
    {
        return is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;
    }

    public function csv(array $headers, array $rows, string $file)
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'safe'], $row));
            }
            fclose($out);
        }, $file.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function xlsx(array $headers, array $rows, string $file)
    {
        $path = tempnam(sys_get_temp_dir(), 'rpt');
        $w = new XlsxWriter;
        $w->openToFile($path);
        $w->addRow(Row::fromValues($headers));
        foreach ($rows as $row) {
            $w->addRow(Row::fromValues(array_map([self::class, 'safe'], $row)));
        }
        $w->close();

        return response()->download($path, $file.'.xlsx')->deleteFileAfterSend(true);
    }

    public function pdf(string $title, array $headers, array $rows, string $file, string $type = 'report')
    {
        $pdfs = app(PdfService::class);
        $logo = $pdfs->logoPath();
        $banner = $pdfs->bannerPath(); // the Mata Rani banner set in Website Settings

        return Pdf::loadView('pdf.report', compact('title', 'headers', 'rows', 'type', 'logo', 'banner'))->setPaper('a4', 'landscape')->download($file.'.pdf');
    }

    /** Dispatch by format; html/print are rendered by the caller. */
    public function download(string $format, string $title, array $headers, array $rows, string $file, string $type = 'report')
    {
        return match ($format) {
            'csv' => $this->csv($headers, $rows, $file),
            'xlsx' => $this->xlsx($headers, $rows, $file),
            'pdf' => $this->pdf($title, $headers, $rows, $file, $type),
            default => null,
        };
    }
}
