<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use App\Models\SafetyScreening;
use App\Services\Safety\SafetyScreeningService;
use Livewire\Form;

final class SafetyForm extends Form
{
    /** @var array<string, mixed> */
    public array $answers = [
        'conditions' => [],
        'symptoms' => [],
        'injuries' => [],
        'recent_surgery' => false,
        'doctor_advised_no_exercise' => false,
        'pregnant' => false,
        'postpartum' => false,
        'takes_medication' => false,
        'joint_pain_worse_with_activity' => false,
    ];

    public function rules(): array
    {
        return SafetyScreeningService::rules('answers.');
    }

    public function fillFrom(?SafetyScreening $screening): void
    {
        if ($screening !== null) {
            $this->answers = array_replace($this->answers, $screening->answers);
        }
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        $this->validate();

        return $this->answers; // whitelisted again by SafetyScreeningService
    }
}
