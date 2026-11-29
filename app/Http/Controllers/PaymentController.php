<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function submit(\Illuminate\Http\Request $request,\App\Models\Order $order){
        \Illuminate\Support\Facades\Gate::authorize('view',$order);
        $request->validate(['amount_usd'=>'required|numeric|min:1','method'=>'required|in:bank_transfer,card,mobile_money','reference'=>'required|max:100','proof'=>'nullable|file|mimetypes:image/jpeg,image/png,application/pdf|max:4096']);
        $path=$request->hasFile('proof')?$request->file('proof')->store('payment-proofs','private'):null;
        \App\Models\Payment::create(['order_id'=>$order->id,'amount_usd'=>$request->amount_usd,'method'=>$request->method,'reference'=>$request->reference,'proof_path'=>$path,'status'=>'pending']);
        return back()->with('success','Payment submitted for finance verification.');
    }
    public function queue(){
        abort_unless(in_array(\Illuminate\Support\Facades\Auth::user()->role,['finance','super_admin']),403);
        $payments=\App\Models\Payment::with('order.buyer','order.vehicle')->where('status','pending')->latest()->paginate(15);
        return view('payments.queue',compact('payments'));
    }
    public function verify(\Illuminate\Http\Request $request,\App\Models\Payment $payment){
        \Illuminate\Support\Facades\Gate::authorize('update',$payment);
        $request->validate(['action'=>'required|in:verify,reject','rejection_reason'=>'required_if:action,reject']);
        \Illuminate\Support\Facades\DB::transaction(function()use($payment,$request){
            $locked=\App\Models\Payment::whereKey($payment->id)->lockForUpdate()->first();
            $locked->update($request->action==='verify'?['status'=>'verified','verified_by'=>\Illuminate\Support\Facades\Auth::id(),'verified_at'=>now()]:['status'=>'rejected','rejection_reason'=>$request->rejection_reason]);
            $order=\App\Models\Order::whereKey($locked->order_id)->lockForUpdate()->first();
            $verified=(float)\App\Models\Payment::where('order_id',$order->id)->where('status','verified')->sum('amount_usd');
            if($request->action==='verify'&&$verified>= (float)$order->total_usd){
                $order->update(['order_status'=>'paid']);
                $order->vehicle()->update(['status'=>'sold']);
                $shipment=\App\Models\Shipment::firstOrCreate(['order_id'=>$order->id],['status'=>'Payment Verified']);
                \App\Models\ShipmentEvent::create(['shipment_id'=>$shipment->id,'milestone'=>'Order Confirmed & Payment Verified','note'=>'Payment verified and commercial invoice issued.','occurred_at'=>now(),'created_by'=>\Illuminate\Support\Facades\Auth::id()]);
                \App\Models\Invoice::create(['order_id'=>$order->id,'invoice_number'=>'CI-'.$order->order_number,'type'=>'commercial','issued_at'=>now(),'items'=>[['description'=>'Commercial sale','amount_usd'=>$order->total_usd]],'total_usd'=>$order->total_usd]);
            }
            \App\Models\NotificationLog::create(['user_id'=>$order->buyer_id,'channel'=>'log','subject'=>'Payment '.$locked->status,'body'=>'Payment '.$locked->reference.' was '.$locked->status.'.','related_type'=>'Payment','related_id'=>$locked->id,'sent_at'=>now()]);
        });
        return back()->with('success','Payment decision recorded.');
    }
}
