<?php

namespace App\Contracts;

use App\DTO\GoogleProfileData;

interface GoogleOAuthServiceInterface
{
    public function buatUrlOtorisasi(?string $fokus = null, ?string $state = null): string;

    public function ambilProfilDariCallback(string $code): GoogleProfileData;
}
