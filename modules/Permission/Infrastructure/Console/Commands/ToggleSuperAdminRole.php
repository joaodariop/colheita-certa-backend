<?php

namespace Modules\Permission\Infrastructure\Console\Commands;

use Illuminate\Console\Command;
use Modules\Permission\Role;
use Modules\User\User;

class ToggleSuperAdminRole extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:toggle-superadmin {email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Add or revoke superadmin role for a user by email';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->error('User not found.');
            return self::FAILURE;
        }

        $roleName = config('user.acl.super_admin_role');
        Role::firstOrCreate(['name' => $roleName]);

        if ($user->hasRole($roleName)) {
            $user->removeRole($roleName);
            $this->info("{$roleName} role revoked from user {$user->name}.");
        } else {
            $user->roles()->detach();
            $user->permissions()->detach();

            $user->assignRole($roleName);
            $this->info("{$roleName} role added to user {$user->name}.");
        }

        return self::SUCCESS;
    }
}
