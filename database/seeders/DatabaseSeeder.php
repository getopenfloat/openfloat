<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (config('database.seed_schema')) {
            $sql = file_get_contents(database_path('schema.sql'));
            DB::transaction(fn () => DB::unprepared($sql));
        }

        $sql = file_get_contents(database_path('catalogue.sql'));
        DB::transaction(fn () => DB::unprepared($sql));

        $sql = file_get_contents(database_path('population.sql'));
        DB::transaction(fn () => DB::unprepared($sql));

        $this->command?->info('Database seeded.');
    }
}
