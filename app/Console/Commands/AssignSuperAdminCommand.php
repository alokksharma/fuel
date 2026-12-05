<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class AssignSuperAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'role:super-admin {email? : The email of the account} {--type=auto : Account type (admin, user, auto)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign the Super Admin role to an Admin or User account';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->argument('email') ?? $this->ask('Enter the email of the account to make Super Admin');
        $type = $this->option('type');

        $account = null;
        $guard = 'api';

        if ($type === 'admin' || $type === 'auto') {
            $account = Admin::where('email', $email)->first();
            if ($account) {
                $guard = 'admin-api';
            }
        }

        if (! $account && ($type === 'user' || $type === 'auto')) {
            $account = User::where('email', $email)->first();
            if ($account) {
                $guard = 'api';
            }
        }

        if (! $account) {
            $this->error("Account with email [{$email}] not found in admins or users tables!");
            return Command::FAILURE;
        }

        // Ensure Super Admin role exists for this guard
        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => $guard]);
        $account->assignRole($role);

        $accountType = $account instanceof Admin ? 'Admin' : 'User';
        $this->info("Successfully assigned [Super Admin] ({$guard}) to {$accountType}: {$account->name} ({$account->email})");

        return Command::SUCCESS;
    }
}
