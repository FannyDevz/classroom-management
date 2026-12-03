<?php

namespace App\Support;

/** Atribut data-tour untuk tur bantuan (dipakai lewat @tour('Judul', 'Penjelasan', urutan)). */
class Tour
{
    public static function attrs(string $title, string $text = '', ?int $step = null): string
    {
        $out = 'data-tour="'.e(__($title)).'" data-tour-text="'.e(__($text)).'"';

        return $step === null ? $out : $out.' data-tour-step="'.$step.'"';
    }
}
