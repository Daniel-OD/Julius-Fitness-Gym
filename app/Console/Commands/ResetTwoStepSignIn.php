<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Last resort for an administrator who lost both the phone and the recovery codes.
 */
class ResetTwoStepSignIn extends Command
{
    protected $signature = 'user:reset-two-step {email : Email of the staff account}';

    protected $description = 'Remove the code app from a staff account, so it is set up again at the next sign-in';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No staff account has this email.');

            return self::FAILURE;
        }

        $user->resetTwoStepSignIn();
        $this->info('Done. The account sets up the code app again at the next sign-in.');

        return self::SUCCESS;
    }
}
