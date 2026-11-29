<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $q=Vehicle::with('images')->withTrashed();
        if($request->filled('search')) $q->where(function($x)use($request){$x->where('make','like','%'.$request->search.'%')->orWhere('model','like','%'.$request->search.'%')->orWhere('stock_code','like','%'.$request->search.'%');});
        $vehicles=$q->latest()->paginate(15)->withQueryString();
        return view('vehicles.index',compact('vehicles'));
    }
    public function create(){ \Illuminate\Support\Facades\Gate::authorize('create',Vehicle::class); return view('vehicles.form',['vehicle'=>new Vehicle]); }
    public function store(Request $request)
    {
        \Illuminate\Support\Facades\Gate::authorize('create',Vehicle::class);
        $data=$request->validate(['stock_code'=>'required|unique:vehicles','chassis_number'=>'required|unique:vehicles','make'=>'required','model'=>'required','year'=>'required|integer','price_usd'=>'required|numeric','mileage_km'=>'required|integer','transmission'=>'required','fuel_type'=>'required','drive_type'=>'required|in:2WD,4WD','body_style'=>'required','engine_cc'=>'nullable|integer','color'=>'nullable','grade'=>'nullable','auction_notes'=>'nullable','port_of_origin'=>'required','status'=>'required|in:available,reserved,sold,shipping,delivered','is_featured'=>'boolean','inspection'=>'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096','images'=>'nullable|array|max:10','images.*'=>'file|mimes:jpg,jpeg,png,svg|max:4096']);
        $data['is_featured']=$request->boolean('is_featured');
        if($request->hasFile('inspection')) $data['inspection_sheet_path']=$request->file('inspection')->store('inspection-sheets','private');
        unset($data['inspection'],$data['images']);
        $vehicle=DB::transaction(fn()=>Vehicle::create($data));
        if($request->hasFile('images')) foreach($request->file('images') as $i=>$file){$path=$file->store('vehicles','public'); VehicleImage::create(['vehicle_id'=>$vehicle->id,'path'=>$path,'sort_order'=>$i,'is_primary'=>$i===0]);}
        return redirect()->route('vehicles.index')->with('success','Vehicle added.');
    }
    public function edit(Vehicle $vehicle){ \Illuminate\Support\Facades\Gate::authorize('update',$vehicle); return view('vehicles.form',compact('vehicle')); }
    public function update(Request $request, Vehicle $vehicle)
    {
        \Illuminate\Support\Facades\Gate::authorize('update',$vehicle);
        $data=$request->validate(['stock_code'=>'required|unique:vehicles,stock_code,'.$vehicle->id,'chassis_number'=>'required|unique:vehicles,chassis_number,'.$vehicle->id,'make'=>'required','model'=>'required','year'=>'required|integer','price_usd'=>'required|numeric','mileage_km'=>'required|integer','transmission'=>'required','fuel_type'=>'required','drive_type'=>'required|in:2WD,4WD','body_style'=>'required','engine_cc'=>'nullable|integer','color'=>'nullable','grade'=>'nullable','auction_notes'=>'nullable','port_of_origin'=>'required','status'=>'required|in:available,reserved,sold,shipping,delivered','is_featured'=>'boolean','inspection'=>'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096','images'=>'nullable|array|max:10','images.*'=>'file|mimes:jpg,jpeg,png,svg|max:4096']);
        $data['is_featured']=$request->boolean('is_featured');
        if($request->hasFile('inspection')) $data['inspection_sheet_path']=$request->file('inspection')->store('inspection-sheets','private');
        unset($data['inspection'],$data['images']); $vehicle->update($data);
        if($request->hasFile('images')) foreach($request->file('images') as $i=>$file){$path=$file->store('vehicles','public'); VehicleImage::create(['vehicle_id'=>$vehicle->id,'path'=>$path,'sort_order'=>$i,'is_primary'=>false]);}
        return redirect()->route('vehicles.index')->with('success','Vehicle updated.');
    }
    public function destroy(Vehicle $vehicle){ \Illuminate\Support\Facades\Gate::authorize('update',$vehicle); $vehicle->delete(); return back()->with('success','Vehicle retired.'); }
}
