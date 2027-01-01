<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TransportDirection;
use App\Models\TransportSelfArrangement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransportSelfArrangement>
 */
class TransportSelfArrangementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'direction' => TransportDirection::Both,
        ];
    }
}
