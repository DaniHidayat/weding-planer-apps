<?php

namespace App\Console\Commands;

use App\Models\Guest;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class BackfillInvitationGuestTokens extends Command
{
    protected $signature = 'invitations:backfill-guest-tokens {--chunk=200 : Jumlah tamu yang diproses per batch}';

    protected $description = 'Isi invite_token untuk tamu lama yang belum memilikinya (aman dijalankan ulang)';

    public function handle(): int
    {
        $chunk = max(1, (int) $this->option('chunk'));
        $updated = 0;

        Guest::withoutGlobalScopes()
            ->whereNull('invite_token')
            ->select('id')
            ->chunkById($chunk, function ($guests) use (&$updated): void {
                foreach ($guests as $guest) {
                    Guest::withoutGlobalScopes()
                        ->whereKey($guest->id)
                        ->update(['invite_token' => Str::random(32)]);

                    $updated++;
                }
            });

        $this->info("{$updated} tamu berhasil diisi invite_token.");

        return self::SUCCESS;
    }
}
