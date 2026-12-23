<?php

namespace Database\Factories;

use App\Modules\Library\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookFactory extends Factory
{
    protected $model = Book::class;

    private static array $titles = [
        'Mathématiques Avancées', 'Physique Chimie', 'Histoire de Tunisie',
        'Géographie Mondiale', 'Langue Arabe', 'Français Littéraire',
        'Sciences Naturelles', 'Informatique de Base', 'Philosophie',
        'Éducation Civique', 'Atlas Géographique', 'Dictionnaire Larousse',
    ];

    public function definition(): array
    {
        return [
            'school_id'      => null,
            'title'          => fake()->unique()->randomElement(self::$titles),
            'author'         => fake()->name(),
            'isbn'           => fake()->unique()->numerify('978-##########'),
            'category'       => fake()->randomElement(['Sciences', 'Littérature', 'Histoire', 'Mathématiques', 'Langues']),
            'published_year' => fake()->numberBetween(2000, 2024),
            'language'       => fake()->randomElement(['fr', 'ar', 'en']),
            'total_copies'   => fake()->numberBetween(2, 10),
            'available_copies' => null, // will be set by service
            'description'    => fake()->optional()->sentence(),
        ];
    }

    public function available(): static
    {
        return $this->state(fn($a) => [
            'total_copies'     => 5,
            'available_copies' => 5,
        ]);
    }

    public function unavailable(): static
    {
        return $this->state(fn($a) => [
            'total_copies'     => 2,
            'available_copies' => 0,
        ]);
    }
}
