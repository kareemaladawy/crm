<?php

namespace Database\Factories;

use App\Models\Deal;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deal>
 */
class DealFactory extends Factory
{
    protected $model = Deal::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->bs(),
            'value' => fake()->randomFloat(2, 100, 50000),
            'currency' => 'USD',
            'expected_close_date' => fake()->dateTimeBetween('now', '+90 days'),
            'pipeline_id' => null,
            'stage_id' => null,
            'outcome' => 'open',
            'owner_id' => User::factory(),
        ];
    }

    public function configure(): static
    {
        // pipeline_id/stage_id default to the deal's own organization's seeded
        // default pipeline/first stage, resolved after organization_id is final
        // (including overrides passed to create()) so the two stay consistent.
        return $this->afterMaking(function (Deal $deal) {
            if ($deal->pipeline_id === null) {
                $pipeline = Organization::find($deal->organization_id)->pipelines()->first();
                $deal->pipeline_id = $pipeline->id;
                $deal->stage_id = $pipeline->stages()->first()->id;
            }
        });
    }
}
