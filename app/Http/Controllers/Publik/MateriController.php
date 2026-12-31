<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\PerbandinganMateri;
use Illuminate\View\View;

class MateriController extends Controller
{
    public function index(): View
    {
        $perbandingan = PerbandinganMateri::query()
            ->whereHas('jalurUjian', fn ($q) => $q->where('slug', 'cpns'))
            ->orderBy('urutan')
            ->get();

        return view('publik.materi', [
            'kurikulum' => config('kurikulum_materi', []),
            'passingGradeCpns' => config('jebolin.passing_grade.cpns'),
            'semuaPassingGrade' => config('jebolin.passing_grade', []),
            'perbandingan' => $perbandingan,
        ]);
    }
}
