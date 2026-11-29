<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home() {
        $featured=\App\Models\Vehicle::with('images')->where('is_featured',true)->whereIn('status',['available','reserved'])->latest()->take(8)->get();
        $heroVehicle=\App\Models\Vehicle::with('images')->where('status','available')->whereHas('images',fn($query)=>$query->where('path','like','%.jpg'))->latest()->first()
            ?? $featured->first();
        return view('public.home',compact('featured','heroVehicle'));
    }
    public function stock(\Illuminate\Http\Request $request) {
        $q=\App\Models\Vehicle::with('images')->whereIn('status',['available','reserved']);
        foreach(['make','model','transmission','fuel_type','drive_type','body_style'] as $key) if($request->filled($key)) $q->where($key,'like','%'.$request->$key.'%');
        if($request->filled('year_from')) $q->where('year','>=',$request->year_from);
        if($request->filled('year_to')) $q->where('year','<=',$request->year_to);
        if($request->filled('price_max')) $q->where('price_usd','<=',$request->price_max);
        if($request->filled('mileage_max')) $q->where('mileage_km','<=',$request->mileage_max);
        if($request->filled('keyword')) $q->where(function($s) use($request){$s->where('make','like','%'.$request->keyword.'%')->orWhere('model','like','%'.$request->keyword.'%')->orWhere('chassis_number','like','%'.$request->keyword.'%')->orWhere('stock_code','like','%'.$request->keyword.'%');});
        $q->orderBy($request->sort==='price_desc'?'price_usd':'price_usd',$request->sort==='price_desc'?'desc':'asc');
        $vehicles=$q->paginate(12)->withQueryString();
        $makes=\App\Models\Vehicle::whereNotNull('make')->distinct()->pluck('make');
        return view('public.stock',compact('vehicles','makes'));
    }
    public function vehicle(\App\Models\Vehicle $vehicle) {
        $similar=\App\Models\Vehicle::with('images')->where('make',$vehicle->make)->whereKeyNot($vehicle->id)->take(4)->get();
        $countries=\App\Models\DestinationCountry::with('ports')->get();
        return view('public.vehicle',compact('vehicle','similar','countries'));
    }
    public function calculator(){ $vehicles=\App\Models\Vehicle::whereIn('status',['available','reserved'])->get(); $countries=\App\Models\DestinationCountry::with('ports')->get(); return view('public.calculator',compact('vehicles','countries')); }
    public function track(){ return view('public.track'); }
    public function trackSubmit(\Illuminate\Http\Request $request){
        $request->validate(['order_number'=>'required','email'=>'required|email']);
        $order=\App\Models\Order::with(['shipment.events','vehicle','buyer','port.country'])->where('order_number',$request->order_number)->whereHas('buyer',fn($q)=>$q->where('email',$request->email))->first();
        abort_unless($order,404,'Order not found.');
        return view('public.track',compact('order'));
    }
    public function contact(){ return view('public.contact'); }
    public function inquiry(\Illuminate\Http\Request $request,\App\Models\Vehicle $vehicle=null){
        $request->validate(['name'=>'required|max:100','email'=>'required|email','phone'=>'nullable','message'=>'required|max:2000']);
        \Illuminate\Support\Facades\RateLimiter::attempt('inquiry:'.$request->ip(),10,function() use($request,$vehicle){\App\Models\Inquiry::create(['user_id'=>optional(\Illuminate\Support\Facades\Auth::user())->id,'vehicle_id'=>$vehicle?->id,'name'=>$request->name,'email'=>$request->email,'phone'=>$request->phone,'message'=>$request->message,'status'=>'open']);},60);
        return back()->with('success','Your inquiry has been received. Our sales team will respond shortly.');
    }
    public function currency(\Illuminate\Http\Request $request){ session(['currency'=>$request->currency==='USD'?'USD':'UGX']); return back(); }
}
