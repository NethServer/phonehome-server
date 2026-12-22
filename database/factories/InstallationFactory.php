<?php

namespace Database\Factories;

use App\Models\Country;
use App\Models\Installation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Installation>
 */
class InstallationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'data' => [
                'uuid' => fake()->uuid(),
                'installation' => 'nethserver',
                'facts' => [
                    'type' => fake()->randomElement(['community', 'enterprise', 'subscription']),
                    'version' => fake()->numerify('#.#.#'),
                ],
            ],
            'country_id' => Country::factory(),
        ];
    }

    /**
     * Retrieve nethserver 8 installation.
     */
    public function nethserver(): static
    {
        return $this->state(function () {
            return [
                'data' => [
                    'uuid' => fake()->uuid(),
                    'installation' => 'nethserver',
                    'facts' => [
                        'cluster' => [],
                        'nodes' => [
                            '1' => [
                                'distro' => [
                                    'name' => fake()->randomElement(['debian', 'rocky', 'centos']),
                                    'version' => fake()->numerify('#.#'),
                                ],
                                'version' => fake()->numerify('#.#.#'),
                            ],
                        ],
                        'modules' => [],
                    ],
                ],
            ];
        });
    }

    /**
     * Add a NethVoice module with the given facts to a nethserver 8 installation.
     *
     * @param  array<string, mixed>  $facts
     */
    public function withNethvoice(array $facts = []): static
    {
        return $this->state(function (array $attributes) use ($facts) {
            $data = $attributes['data'];
            $data['facts']['modules'][] = array_merge([
                'id' => 'nethvoice1',
                'module' => 'nethvoice',
                'version' => fake()->numerify('#.#.#'),
            ], $facts);

            return ['data' => $data];
        });
    }

    /**
     * Retrieve nethsecurity installation.
     */
    public function nethsecurity(): static
    {
        return $this->state(function () {
            return [
                'data' => [
                    'uuid' => fake()->uuid(),
                    'installation' => 'nethsecurity',
                    'facts' => [
                        'distro' => [
                            'name' => fake()->randomElement(['debian', 'rocky', 'centos']),
                            'version' => fake()->numerify('#.#'),
                        ],
                        'version' => fake()->numerify('#.#.#'),
                    ],
                ],
            ];
        });
    }
}
