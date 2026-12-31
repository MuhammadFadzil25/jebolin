<?php

namespace App\DTO;

readonly class GoogleProfileData
{
    public function __construct(
        public string $googleId,
        public string $name,
        public string $email,
        public ?string $avatarUrl = null,
    ) {}
}
