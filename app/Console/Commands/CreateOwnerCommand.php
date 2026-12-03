<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Domains\Identity\Actions\CreateOwner;
use App\Domains\Identity\Models\Household;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('app:create-owner')]
#[Description('Create the owner account and household. Public registration is disabled.')]
class CreateOwnerCommand extends Command
{
    use PasswordValidationRules, ProfileValidationRules;

    public function handle(CreateOwner $createOwner): int
    {
        if (Household::query()->exists()) {
            $this->error('A household already exists, so the owner has already been created.');

            return self::FAILURE;
        }

        $input = [
            'name' => (string) $this->ask('Your name'),
            'email' => Str::lower((string) $this->ask('Email address')),
            'household' => (string) $this->ask('Household name'),
            'timezone' => (string) $this->ask('Timezone', config()->string('app.default_user_timezone')),
            'password' => (string) $this->secret('Password'),
            'password_confirmation' => (string) $this->secret('Confirm password'),
        ];

        $validator = Validator::make($input, [
            ...$this->profileRules(),
            'household' => ['required', 'string', 'max:255'],
            'timezone' => ['required', 'timezone:all'],
            'password' => $this->passwordRules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $createOwner->handle($input['name'], $input['email'], $input['password'], $input['household'], $input['timezone']);

        $this->info('Owner created. You can now log in.');

        return self::SUCCESS;
    }
}
