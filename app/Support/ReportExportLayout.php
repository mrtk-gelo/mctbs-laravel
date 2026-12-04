<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class ReportExportLayout
{
    public static function title(string $reportType, string $fromDate, string $toDate): string
    {
        $from = Carbon::parse($fromDate);
        $to = Carbon::parse($toDate);
        $dateLabel = $from->isSameDay($to)
            ? 'as of '.$from->format('F j, Y')
            : 'for '.$from->format('F j, Y').' to '.$to->format('F j, Y');

        return $reportType.' Report '.$dateLabel;
    }
}
