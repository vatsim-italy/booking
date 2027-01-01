<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\PreAccessService;
use Illuminate\Console\Command;

#[\Illuminate\Console\Attributes\Description('Give pre-access to known users that are on one of the pre-access lists.')]
#[\Illuminate\Console\Attributes\Signature('users:update-preaccess')]
class UpdatePreAccessUsers extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(PreAccessService $preAccess): int
    {
        $users = User::query()
            ->whereKey($preAccess->cids())
            ->where('is_preaccess', false)
            ->get();

        foreach ($users as $user) {
            $user->forceFill(['is_preaccess' => true])->save();
        }

        $this->info(sprintf('Gave pre-access to %d user(s).', $users->count()));

        return Command::SUCCESS;
    }
}
