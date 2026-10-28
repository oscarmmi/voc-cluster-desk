<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Services\Clustering\TfidfClusterer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $comments = [
            'My package arrived four days late and the tracking page never updated.',
            'The delivery estimate kept changing, and my package showed up after the weekend.',
            'I paid for express shipping but the order still arrived late.',
            'Tracking said delivered, but my package was left at the wrong building.',
            'I was charged twice for the same order and need the extra charge refunded.',
            'The invoice includes an extra charge that was not shown at checkout.',
            'My refund is delayed, and support cannot explain the disputed charge.',
            'The discount was missing and caused a higher charge than expected.',
            'The product lid cracked after its first use and the replacement has the same defect.',
            'One part of the product was broken straight out of the box.',
            'The product stopped working after a few days of normal use.',
            'The product finish is scratched and the quality feels much worse than the photos.',
        ];

        foreach ($comments as $body) {
            Comment::query()->create(['body' => $body]);
        }

        app(TfidfClusterer::class)->cluster();
    }
}
