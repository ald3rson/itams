<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class EncryptUserNames extends Command
{
    protected $signature = 'users:encrypt-names';
    protected $description = 'Encrypt existing user names in the database';

    public function handle()
    {
        $this->info('Starting to encrypt user names...');
        
        // Get all users where name is not encrypted (assuming encrypted names are longer)
        $users = User::whereNotNull('name')->get();
        
        $this->info("Found {$users->count()} users to process.");
        
        $progressBar = $this->output->createProgressBar($users->count());
        
        foreach ($users as $user) {
            try {
                // Check if name is already encrypted by trying to decrypt it
                $isAlreadyEncrypted = false;
                try {
                    Crypt::decryptString($user->getRawOriginal('name'));
                    $isAlreadyEncrypted = true;
                } catch (\Exception $e) {
                    // Not encrypted, proceed with encryption
                }
                
                if (!$isAlreadyEncrypted) {
                    $plainName = $user->getRawOriginal('name');
                    $encryptedName = Crypt::encryptString($plainName);
                    $nameHash = hash('sha256', strtolower(trim($plainName)));
                    
                    // Update directly in database to avoid model events
                    DB::table('users')
                        ->where('id', $user->id)
                        ->update([
                            'name' => $encryptedName,
                            'name_hash' => $nameHash,
                        ]);
                    
                    $this->line("Encrypted name for user ID: {$user->id}");
                }
                
            } catch (\Exception $e) {
                $this->error("Failed to encrypt name for user ID: {$user->id}. Error: " . $e->getMessage());
            }
            
            $progressBar->advance();
        }
        
        $progressBar->finish();
        $this->newLine();
        $this->info('User name encryption completed!');
    }
}