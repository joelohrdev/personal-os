<?php

namespace App\Domains\Identity\Http\Requests;

use App\Domains\Identity\Models\Household;
use App\Domains\Weather\Support\OpenMeteo;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;
use Throwable;

class UpdateHouseholdRequest extends FormRequest
{
    /**
     * @var array{weather_place: string|null, weather_latitude: float|null, weather_longitude: float|null}|null
     */
    private ?array $weatherLocation = null;

    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('household'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'weather_location' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Look up a new weather location so an unknown place is a validation error.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->has('weather_location')) {
                    return;
                }

                $query = trim($this->string('weather_location')->toString());
                $household = $this->route('household');

                if ($query === '') {
                    $this->weatherLocation = ['weather_place' => null, 'weather_latitude' => null, 'weather_longitude' => null];

                    return;
                }

                if ($household instanceof Household && $query === $household->weather_place) {
                    return;
                }

                try {
                    $place = app(OpenMeteo::class)->findPlace($query);
                } catch (Throwable $exception) {
                    report($exception);
                    $validator->errors()->add('weather_location', __('The place could not be looked up right now. Try again later.'));

                    return;
                }

                if ($place === null) {
                    $validator->errors()->add('weather_location', __('No place by that name was found. Try a city or ZIP code.'));

                    return;
                }

                $this->weatherLocation = ['weather_place' => $place['name'], 'weather_latitude' => $place['latitude'], 'weather_longitude' => $place['longitude']];
            },
        ];
    }

    /**
     * The household attributes to save.
     *
     * @return array<string, string|float|null>
     */
    public function householdAttributes(): array
    {
        return ['name' => $this->string('name')->toString(), ...($this->weatherLocation ?? [])];
    }
}
