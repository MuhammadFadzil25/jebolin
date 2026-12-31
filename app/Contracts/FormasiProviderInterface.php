<?php

namespace App\Contracts;

use App\DTO\FormasiItemData;

interface FormasiProviderInterface
{
    /**
     * @return list<FormasiItemData>
     */
    public function cariFormasi(
        ?string $jalurSlug,
        ?string $kataKunci,
        int $limit = 30,
        ?string $instansi = null,
        ?string $jenjang = null,
        ?string $jurusan = null,
        ?string $jenisFormasi = null,
        ?string $region = null,
        ?string $provinsi = null,
    ): array;
}
