<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'skillscroll:create-admin
                            {--name= : Full name of the admin user}
                            {--username= : Unique username}
                            {--email= : Unique email address}
                            {--password= : Password (min 8 characters)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create an active SkillScroll administrator account securely from the CLI';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = (string) ($this->option('name') ?: $this->ask('Admin full name'));
        $username = strtolower(trim((string) ($this->option('username') ?: $this->ask('Admin username'))));
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Admin email'))));
        $password = (string) ($this->option('password') ?: $this->secret('Admin password (min 8 characters)'));

        $validator = Validator::make([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = new User([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
        ]);
        $admin->role = User::ROLE_ADMIN;
        $admin->is_active = true;
        $admin->email_verified_at = now();
        $admin->save();

        $this->info("Admin account created successfully: {$admin->email} ({$admin->id})");

        return self::SUCCESS;
    }
}
