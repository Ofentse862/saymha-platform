<?php

namespace Database\Seeders;

use App\Models\LibraryItem;
use Illuminate\Database\Seeder;

/** External, peer-reviewed scholarship found by search. Citation details only; no files are hosted. */
class LibrarySeeder extends Seeder
{
    public function run(): void
    {
        foreach (json_decode(file_get_contents(__DIR__.'/library.json'), true) as $p) {
            $doi = $p['ids']['doi'][0] ?? null;
            LibraryItem::updateOrCreate(['doi' => $doi], ['title' => rtrim($p['title'], '.'), 'authors' => $p['authors'], 'type' => 'External research']);
        }
    }
}
