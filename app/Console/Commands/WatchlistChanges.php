<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('roadster:watchlist-changes')]
#[Description('Notify watchlist users of price or status changes')]
class WatchlistChanges extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $changes=0;
        foreach (\App\Models\Watchlist::with('vehicle','user')->get() as $watch) {
            if (!$watch->vehicle) continue;
            if ((float)$watch->last_known_price !== (float)$watch->vehicle->price_usd) {
                \App\Models\NotificationLog::create(['user_id'=>$watch->user_id,'channel'=>'log','subject'=>'Watchlist price changed','body'=>'The price for '.$watch->vehicle->make.' '.$watch->vehicle->model.' changed.','related_type'=>'Vehicle','related_id'=>$watch->vehicle_id,'sent_at'=>now()]);
                $watch->update(['last_known_price'=>$watch->vehicle->price_usd]); $changes++;
            }
        }
        $this->info('Watchlist changes notified: '.$changes);
    }
}
