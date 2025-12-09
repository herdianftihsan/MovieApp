<?php

namespace Database\Seeders;

use App\Models\Movie;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RatingnSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        DB::table('ratingns')->truncate();

        $movies = Movie::all();
        $users = User::all();

        $ratings = [];

        foreach ($movies as $movie) {
              foreach ($users as $user) {
                $ratings[] = [
                    'user_id' => $user->id,
                    'movie_id' => $movie->id,
                    'rating' => fake()->randomFloat(1, 0, 10)
                ];
            }
        }

        DB::table('ratingns')->insert($ratings);

        Schema::enableForeignKeyConstraints();
    }
}
