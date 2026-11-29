<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Vehicle;
use App\Models\FreightRate;
use App\Models\Setting;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $q=Order::with(['buyer','vehicle','port']);
        if(Auth::user()->role==='buyer') $q->where('buyer_id',Auth::id());
        if($request->filled('status')) $q->where('order_status',$request->status);
        $orders=$q->latest()->paginate(15)->withQueryString();
        return view('orders.index',compact('orders'));
    }

    public function show(Order $order)
    {
        \Illuminate\Support\Facades\Gate::authorize('view',$order);
        $order->load(['buyer','vehicle.images','port.country','payments','invoices','shipment.events','documents']);
        return view('orders.show',compact('order'));
    }

    public function reserve(Request $request, Vehicle $vehicle)
    {
        \Illuminate\Support\Facades\Gate::authorize('create',Order::class);
        $request->validate(['destination_port_id'=>'required|exists:destination_ports,id','shipping_method'=>'required|in:roro,container','incoterm'=>'required|in:FOB,CIF']);
        $order=null;
        DB::transaction(function() use($request,$vehicle,&$order){
            $locked=Vehicle::whereKey($vehicle->id)->lockForUpdate()->first();
            abort_unless($locked->status==='available',409,'This vehicle is no longer available.');
            $rate=FreightRate::where('destination_port_id',$request->destination_port_id)->where('shipping_method',$request->shipping_method)->where('is_active',true)->first();
            $freight=(float)($rate?->freight_usd?:1200);
            $insurance=$request->incoterm==='CIF'?round($locked->price_usd*((float)($rate?->insurance_percent??3)/100),2):0;
            $order=Order::create(['order_number'=>'RST-'.date('Y').'-'.str_pad((string)(Order::count()+1),5,'0',STR_PAD_LEFT),'buyer_id'=>Auth::id(),'vehicle_id'=>$locked->id,'destination_port_id'=>$request->destination_port_id,'shipping_method'=>$request->shipping_method,'vehicle_price_usd'=>$locked->price_usd,'freight_usd'=>$freight,'insurance_usd'=>$insurance,'total_usd'=>$locked->price_usd+$freight+$insurance,'incoterm'=>$request->incoterm,'order_status'=>'reserved','hold_expires_at'=>now()->addHours((int)(Setting::first()?->hold_hours?:48))]);
            $locked->update(['status'=>'reserved']);
            Invoice::create(['order_id'=>$order->id,'invoice_number'=>'PI-'.$order->order_number,'type'=>'proforma','issued_at'=>now(),'items'=>[['description'=>$locked->make.' '.$locked->model,'amount_usd'=>$locked->price_usd],['description'=>'Freight','amount_usd'=>$freight],['description'=>'Insurance','amount_usd'=>$insurance]],'total_usd'=>$order->total_usd]);
        });
        return redirect()->route('orders.show',$order)->with('success','Reservation confirmed. Webale nnyo!');
    }
}
