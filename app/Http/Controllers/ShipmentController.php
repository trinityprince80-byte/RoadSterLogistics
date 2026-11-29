<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function index(){ $shipments=\App\Models\Shipment::with('order.buyer','order.vehicle')->latest()->paginate(15); return view('shipments.index',compact('shipments')); }
    public function update(\Illuminate\Http\Request $request,\App\Models\Shipment $shipment){
        \Illuminate\Support\Facades\Gate::authorize('update',$shipment);
        $request->validate(['milestone'=>'required|string','note'=>'nullable','vessel_name'=>'nullable','voyage_or_container_no'=>'nullable','etd'=>'nullable|date','eta'=>'nullable|date','status'=>'nullable']);
        \Illuminate\Support\Facades\DB::transaction(function()use($shipment,$request){
            $shipment->update($request->only(['vessel_name','voyage_or_container_no','etd','eta','status']));
            \App\Models\ShipmentEvent::create(['shipment_id'=>$shipment->id,'milestone'=>$request->milestone,'note'=>$request->note,'occurred_at'=>now(),'created_by'=>\Illuminate\Support\Facades\Auth::id()]);
            \App\Models\NotificationLog::create(['user_id'=>$shipment->order->buyer_id,'channel'=>'log','subject'=>'Shipment milestone updated','body'=>'Milestone: '.$request->milestone,'related_type'=>'Shipment','related_id'=>$shipment->id,'sent_at'=>now()]);
        });
        return back()->with('success','Shipment milestone recorded.');
    }
}
