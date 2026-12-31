<?php

namespace App\Enums;

enum RoleSlug: string
{
    case Peserta = 'peserta';
    case Admin = 'admin';
    case TimKonten = 'tim_konten';
    case AdminIt = 'admin_it';
}
