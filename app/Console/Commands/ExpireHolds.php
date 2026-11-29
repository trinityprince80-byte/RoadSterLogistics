<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('roadster:expire-holds')]
#[Description('Cancel expired unpaid vehicle holds')]
class ExpireHolds extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $expired = \App\Models\Order::where('hold_expires_at','<=',now())->whereIn('order_status',['reserved','pending_payment'])->with('vehicle','buyer')->get();
        foreach ($expired as $order) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($order) {
                $locked=$order->fresh();
                $locked->update(['order_status'=>'cancelled','hold_expires_at'=>null]);
                $locked->vehicle()->update(['status'=>'available']);
                \App\Models\NotificationLog::create(['user_id'=>$locked->buyer_id,'channel'=>'log','subject'=>'Reservation expired','body'=>'Your reservation '.$locked->order_number.' expired and the vehicle was released.','related_type'=>'Order','related_id'=>$locked->id,'sent_at'=>now()]);
            });
        }
        $this->info('Expired holds processed: '.$expired->count());
    }
}
