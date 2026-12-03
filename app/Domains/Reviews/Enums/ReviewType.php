<?php

namespace App\Domains\Reviews\Enums;

enum ReviewType: string
{
    case Morning = 'morning';
    case Evening = 'evening';

    /**
     * Written questions, keyed by the name stored in the answers.
     *
     * @return array<string, string>
     */
    public function questions(): array
    {
        return match ($this) {
            self::Morning => [
                'grateful' => 'What am I grateful for?',
                'family_attention' => 'Does anyone in my family need my attention today?',
                'good_day' => 'What would make today a good day?',
                'challenges' => 'Any challenges I expect? (optional)',
                'intention' => 'My intention or schedule changes (optional)',
            ],
            self::Evening => [
                'went_well' => 'What went well today?',
                'went_badly' => 'What did not go well?',
                'learned' => 'What did I learn?',
                'family_time' => 'Did I spend meaningful time with my family?',
                'weighing' => 'Is anything weighing on my mind?',
                'tomorrow' => 'What needs attention tomorrow?',
                'grateful' => 'What am I grateful for?',
            ],
        };
    }

    public function asksAboutSleep(): bool
    {
        return $this === self::Morning;
    }
}
