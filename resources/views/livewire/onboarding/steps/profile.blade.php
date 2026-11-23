{{-- Expects a ProfileForm bound as "profile" on the parent component. --}}
@php
    $equipmentOptions = \App\Enums\Equipment::options();
    $timezones = ['Africa/Algiers', 'Africa/Casablanca', 'Africa/Tunis', 'Africa/Cairo', 'Asia/Riyadh', 'Asia/Dubai', 'Asia/Amman', 'Asia/Beirut', 'Europe/Paris', 'Europe/London', 'UTC'];
@endphp
<div class="grid gap-4 sm:grid-cols-2">
    <x-ui.input :label="__('app.profile.birth_date')" model="profile.birth_date" type="date" max="{{ now()->subYears(13)->toDateString() }}" />
    <x-ui.select :label="__('app.profile.sex')" model="profile.sex" :placeholder="__('app.profile.prefer_not')"
        :options="['male' => __('app.profile.male'), 'female' => __('app.profile.female')]" />
    <x-ui.input :label="__('app.profile.height_cm')" model="profile.height_cm" type="number" inputmode="numeric" min="100" max="250" />
    <x-ui.input :label="__('app.profile.weight_kg')" model="profile.weight_kg" type="number" inputmode="decimal" step="0.1" min="30" max="300" />
    <x-ui.select :label="__('app.profile.activity_level')" model="profile.activity_level" :options="\App\Enums\ActivityLevel::options()" />
    <x-ui.select :label="__('app.profile.experience_level')" model="profile.experience_level" :options="\App\Enums\ExperienceLevel::options()" />
    <x-ui.select :label="__('app.profile.training_location')" model="profile.training_location" :options="\App\Enums\TrainingLocation::options()" live />
    <x-ui.select :label="__('app.profile.timezone')" model="profile.timezone" :options="array_combine($timezones, $timezones)" />

    <div class="sm:col-span-2">
        @if ($profile->training_location === 'gym')
            <x-ui.alert type="info">{{ __('app.profile.gym_equipment_note') }}</x-ui.alert>
        @else
            <x-ui.chip-group :label="__('app.profile.equipment')" model="profile.equipment" :options="$equipmentOptions" />
            <p class="mt-2 text-xs text-slate-500">{{ __('app.profile.equipment_hint') }}</p>
        @endif
    </div>
</div>
