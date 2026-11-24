<?php

declare(strict_types=1);

namespace App\Livewire\Coach;

use App\Livewire\Concerns\InteractsWithUser;
use App\Models\CoachProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Coach edits the profile members see after linking. */
#[Layout('layouts.app')]
final class Profile extends Component
{
    use InteractsWithUser;

    public string $headline = '';

    /** Comma-separated in the form, stored as a JSON list. */
    public string $specialties = '';

    /** One per line in the form, stored as a JSON list. */
    public string $certifications = '';

    public ?int $years_experience = null;

    public string $availability = '';

    public string $location = '';

    public string $bio = '';

    public string $whatsapp = '';

    public bool $accepting_clients = true;

    public bool $show_contact = true;

    public string $city = '';

    public string $address = '';

    public ?string $latitude = null;

    public ?string $longitude = null;

    public string $google_maps_url = '';

    public function mount(): void
    {
        $user = $this->user();
        $p = CoachProfile::forCoach($user);

        $this->headline = (string) $p->headline;
        $this->specialties = implode('، ', $p->specialties ?? []);
        $this->certifications = implode("\n", $p->certifications ?? []);
        $this->years_experience = $p->years_experience;
        $this->availability = (string) $p->availability;
        $this->location = (string) $p->location;
        $this->bio = (string) $user->bio;
        $this->whatsapp = (string) $user->whatsapp;
        $this->accepting_clients = $p->accepting_clients;
        $this->show_contact = $p->show_contact;
        $this->city = (string) $p->city;
        $this->address = (string) $p->address;
        $this->latitude = $p->latitude !== null ? (string) $p->latitude : null;
        $this->longitude = $p->longitude !== null ? (string) $p->longitude : null;
        $this->google_maps_url = (string) $p->google_maps_url;
    }

    public function save(): void
    {
        $data = $this->validate([
            'headline' => ['nullable', 'string', 'max:120'],
            'specialties' => ['nullable', 'string', 'max:500'],
            'certifications' => ['nullable', 'string', 'max:2000'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'availability' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:160'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'whatsapp' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]{6,20}$/'],
            'accepting_clients' => ['boolean'],
            'show_contact' => ['boolean'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'google_maps_url' => ['nullable', 'url:https', 'max:500', 'regex:#^https://(www\.)?(google\.[a-z.]+/maps|maps\.google\.[a-z.]+|maps\.app\.goo\.gl|goo\.gl/maps)#i'],
        ], [], $this->validationAttributes());

        $user = $this->user();

        DB::transaction(function () use ($user, $data): void {
            CoachProfile::forCoach($user)->update([
                'headline' => $data['headline'] ?: null,
                'specialties' => self::splitList($data['specialties'] ?? '', '/[,،\n]+/u', 12),
                'certifications' => self::splitList($data['certifications'] ?? '', '/\R+/u', 20),
                'years_experience' => $data['years_experience'],
                'availability' => $data['availability'] ?: null,
                'location' => $data['location'] ?: null,
                'accepting_clients' => $data['accepting_clients'],
                'show_contact' => $data['show_contact'],
                'city' => $data['city'] ?: null,
                'address' => $data['address'] ?: null,
                'latitude' => filled($data['latitude']) ? round((float) $data['latitude'], 7) : null,
                'longitude' => filled($data['longitude']) ? round((float) $data['longitude'], 7) : null,
                'google_maps_url' => $data['google_maps_url'] ?: null,
            ]);

            $user->update(['bio' => $data['bio'] ?: null, 'whatsapp' => $data['whatsapp'] ?: null]);
        });

        $this->toast(__('app.coach_profile.saved'));
    }

    /** @return list<string> */
    private static function splitList(string $value, string $pattern, int $max): array
    {
        $items = array_map(fn (string $s): string => mb_substr(trim($s), 0, 120), preg_split($pattern, $value) ?: []);

        return array_slice(array_values(array_unique(array_filter($items, fn (string $s): bool => $s !== ''))), 0, $max);
    }

    /** @return array<string, string> */
    private function validationAttributes(): array
    {
        return collect(['headline', 'specialties', 'certifications', 'years_experience', 'availability', 'location', 'bio', 'whatsapp'])
            ->mapWithKeys(fn (string $f): array => [$f => __('app.coach_profile.' . $f)])
            ->merge(collect(['city', 'address', 'latitude', 'longitude', 'google_maps_url'])
                ->mapWithKeys(fn (string $f): array => [$f => __('pro.coach_location.' . $f)]))
            ->all();
    }

    public function render(): View
    {
        $profile = CoachProfile::forCoach($this->user());

        return view('livewire.coach.profile', [
            'code' => $profile->code,
            'profile' => $profile,
            'reviews' => $profile->reviews()->visible()->with('member:id,name')->latest()->limit(10)->get(),
        ])->title(__('app.coach_profile.title'));
    }
}
