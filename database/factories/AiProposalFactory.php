<?php

namespace Database\Factories;

use App\Domains\Identity\Models\Household;
use App\Domains\Intelligence\Enums\ProposalKind;
use App\Domains\Intelligence\Models\AiProposal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiProposal>
 */
class AiProposalFactory extends Factory
{
    protected $model = AiProposal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'user_id' => fn (array $attributes): int => Household::query()->whereKey($attributes['household_id'])->firstOrFail()->owner_user_id,
            'kind' => ProposalKind::CreateTask,
            'payload' => ['title' => 'Book the dentist', 'due_on' => null],
            'summary' => 'Add task: Book the dentist',
        ];
    }
}
