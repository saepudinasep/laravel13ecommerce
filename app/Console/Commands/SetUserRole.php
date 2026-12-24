<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:set-user-role')]
#[Description('Command description')]
class SetUserRole extends Command
{
    protected $signature = 'user:role {email} {role : ADM, STF, atau USR}';

    protected $description = 'Ubah role user';
    /**
     * Execute the console command.
     */

    public function handle(): int
    {
        $role = strtoupper($this->argument('role'));
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user || ! in_array($role, ['ADM', 'STF', 'USR'], true)) {
            $this->error('User tidak ditemukan atau role tidak valid.');

            return self::FAILURE;
        }

        $user->forceFill(['utype' => $role])->save();
        $this->info("{$user->email} sekarang {$role}.");

        return self::SUCCESS;
    }
}
