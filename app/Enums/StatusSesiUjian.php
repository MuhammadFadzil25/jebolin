<?php

namespace App\Enums;

enum StatusSesiUjian: string
{
    case Berjalan = 'berjalan';
    case Selesai = 'selesai';
    case Kedaluwarsa = 'kedaluwarsa';
}
