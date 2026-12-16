<?php

namespace App\Support;

use Carbon\Carbon;

class Hindi
{
    private const MONTHS = ['', 'जनवरी', 'फ़रवरी', 'मार्च', 'अप्रैल', 'मई', 'जून', 'जुलाई', 'अगस्त', 'सितंबर', 'अक्टूबर', 'नवंबर', 'दिसंबर'];

    public static function date($date, bool $hindi = true): string
    {
        $d = Carbon::parse($date);

        return $hindi
            ? $d->day.' '.self::MONTHS[$d->month].' '.$d->year
            : $d->format('d F Y');
    }

    /** "16:00" => "शाम 4:00 बजे" */
    public static function time($time, bool $hindi = true): string
    {
        $t = Carbon::parse($time);
        if (! $hindi) {
            return $t->format('g:i A');
        }
        $h = (int) $t->format('G');
        $part = match (true) {
            $h < 4 => 'रात',
            $h < 12 => 'सुबह',
            $h < 16 => 'दोपहर',
            $h < 20 => 'शाम',
            default => 'रात',
        };

        return $part.' '.$t->format('g:i').' बजे';
    }
}
