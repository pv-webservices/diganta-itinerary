<?php

namespace App\Support;

class Money
{
    /** Indian digit grouping: ₹1,18,000 */
    public static function inr(int|float|null $n): string
    {
        $n = (int) round((float) $n);
        $s = (string) abs($n);
        if (strlen($s) > 3) {
            $tail = substr($s, -3);
            $head = substr($s, 0, -3);
            $head = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $head);
            $s = $head.','.$tail;
        }

        return ($n < 0 ? '-' : '').'₹'.$s;
    }
}
