<?php

declare(strict_types=1);

namespace App\Livewire\MyCoach;

use App\Livewire\Concerns\InteractsWithUser;
use App\Models\CoachClientLink;
use App\Models\CoachReview;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Linked members rate their coach (1–5 stars + comment). One editable review per member and coach. */
final class Review extends Component
{
    use InteractsWithUser;

    #[Locked]
    public int $coachId;

    public int $rating = 0;

    public string $comment = '';

    public bool $editing = false;

    public function mount(int $coachId): void
    {
        $this->coachId = $coachId;
        $existing = $this->existing();
        if ($existing) {
            $this->rating = $existing->rating;
            $this->comment = (string) $existing->comment;
        }
    }

    private function existing(): ?CoachReview
    {
        return CoachReview::query()->where('coach_id', $this->coachId)->where('member_id', $this->user()->id)->first();
    }

    private function isLinked(): bool
    {
        return CoachClientLink::query()
            ->where('coach_id', $this->coachId)
            ->where('client_id', $this->user()->id)
            ->active()
            ->exists();
    }

    public function setRating(int $stars): void
    {
        $this->rating = max(1, min(5, $stars));
        $this->editing = true;
    }

    public function save(): void
    {
        abort_unless($this->isLinked(), 403);

        $this->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], ['rating.between' => __('pro.reviews.pick_stars')], ['rating' => __('pro.reviews.rating'), 'comment' => __('pro.reviews.comment')]);

        $review = $this->existing() ?? new CoachReview();
        $review->forceFill(['coach_id' => $this->coachId, 'member_id' => $this->user()->id]);
        $review->fill(['rating' => $this->rating, 'comment' => trim($this->comment) ?: null])->save();

        $this->editing = false;
        $this->toast(__('pro.reviews.saved'));
    }

    public function delete(): void
    {
        $this->existing()?->delete();
        $this->reset('rating', 'comment', 'editing');
        $this->toast(__('pro.reviews.deleted'));
    }

    public function render(): View
    {
        return view('livewire.my-coach.review', [
            'existing' => $this->existing(),
            'recent' => CoachReview::query()->where('coach_id', $this->coachId)->visible()
                ->where('member_id', '!=', $this->user()->id)
                ->with('member:id,name')->latest()->limit(3)->get(),
        ]);
    }
}
