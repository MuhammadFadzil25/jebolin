<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\LaporanSoal;
use App\Models\LogAktivitas;
use App\Models\Soal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LaporanSoalController extends Controller
{
    public function simpan(Request $request, Soal $soal): JsonResponse
    {
        $data = $request->validate([
            'sesi_ujian_id' => ['nullable', 'integer', 'exists:sesi_ujian,id'],
            'kategori' => ['required', 'string', 'in:kunci_salah,soal_ambigu,typo,lainnya'],
            'catatan' => ['required', 'string', 'min:8', 'max:1000'],
        ], [
            'kategori.required' => 'Pilih kategori kendala soal.',
            'catatan.min' => 'Jelaskan kendala minimal 8 karakter agar tim konten mudah memverifikasi.',
        ]);

        $laporan = LaporanSoal::create([
            'user_id' => $request->user()->id,
            'soal_id' => $soal->id,
            'sesi_ujian_id' => $data['sesi_ujian_id'] ?? null,
            'kategori' => $data['kategori'],
            'catatan' => $data['catatan'],
            'status' => 'menunggu',
        ]);

        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => 'peserta_lapor_soal',
            'objek_tipe' => 'laporan_soal',
            'objek_id' => $laporan->id,
            'ringkasan_json' => [
                'soal_id' => $soal->id,
                'kategori' => $data['kategori'],
                'status' => 'berhasil',
            ],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Terima kasih! Laporan soal telah masuk antrean tinjauan Tim Konten.',
            'data' => [
                'id' => $laporan->id,
                'status' => $laporan->status,
            ],
        ]);
    }
}
