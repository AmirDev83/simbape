<?php

namespace App\Support;

/** Nama di blok tanda tangan dicetak TANPA gelar depan & belakang (keputusan user 2026-12-17). */
class Nama
{
    public static function tanpaGelar(?string $nama): string
    {
        $tanpaBelakang = trim(explode(',', (string) $nama)[0]);
        $hasil = preg_replace('/^(?:(?:prof|drs|dra|drg|dr|ir|hj|h|kh)\.\s*)+/i', '', $tanpaBelakang);

        return $hasil !== '' ? $hasil : $tanpaBelakang;
    }
}
