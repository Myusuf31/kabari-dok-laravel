<?php

namespace Database\Seeders;

use App\Services\DataDemo;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DataDemo::isi();
    }
}
