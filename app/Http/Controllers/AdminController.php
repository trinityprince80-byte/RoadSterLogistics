<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function settings(){ return view('admin.settings',['settings'=>\App\Models\Setting::first()]); }
    public function updateSettings(\Illuminate\Http\Request $request){
        $data=$request->validate(['usd_to_ugx'=>'required|numeric|min:1','hold_hours'=>'required|integer|min:1','company_name'=>'required','company_address'=>'required','company_phone'=>'required','company_email'=>'required|email','whatsapp'=>'required','bank_details'=>'required']);
        \App\Models\Setting::first()->update($data);
        return back()->with('success','Settings updated.');
    }
    public function countries(){ $countries=\App\Models\DestinationCountry::with('ports')->paginate(15); return view('admin.countries',compact('countries')); }
    public function ports(){ $ports=\App\Models\DestinationPort::with('country')->paginate(15); $countries=\App\Models\DestinationCountry::get(); return view('admin.ports',compact('ports','countries')); }
    public function rates(){ $rates=\App\Models\FreightRate::with('port.country')->paginate(15); $ports=\App\Models\DestinationPort::with('country')->get(); return view('admin.rates',compact('rates','ports')); }
    public function users(){ $users=\App\Models\User::latest()->paginate(15); return view('admin.users',compact('users')); }
    public function updateUser(\Illuminate\Http\Request $request,\App\Models\User $user){
        $data=$request->validate(['role'=>'required|in:super_admin,inventory_manager,sales,finance,logistics,buyer','status'=>'required|in:active,suspended']);
        $user->update($data); return back()->with('success','User updated.');
    }
    public function audit(){ $logs=\App\Models\AuditLog::latest('created_at')->paginate(20); return view('admin.audit',compact('logs')); }
    public function bulk(){ return view('admin.bulk'); }
    public function bulkImport(\Illuminate\Http\Request $request){
        $request->validate(['csv'=>'required|file|mimes:csv,txt|max:4096']);
        $rows=array_map('str_getcsv',file($request->file('csv')->getRealPath())); $header=array_shift($rows); $created=$errors=[];
        foreach($rows as $i=>$row){ if(count($row)!==count($header)){ $errors[]='Row '.($i+2).': wrong column count'; continue;} $data=array_combine($header,$row); if(empty($data['stock_code'])||empty($data['chassis_number'])){$errors[]='Row '.($i+2).': stock code and chassis number required';continue;} try{ \App\Models\Vehicle::create(['stock_code'=>$data['stock_code'],'chassis_number'=>$data['chassis_number'],'make'=>$data['make'],'model'=>$data['model'],'year'=>$data['year'],'price_usd'=>$data['price_usd'],'mileage_km'=>$data['mileage_km']??0,'transmission'=>$data['transmission'],'fuel_type'=>$data['fuel_type'],'drive_type'=>$data['drive_type'],'body_style'=>$data['body_style'],'engine_cc'=>$data['engine_cc']??null,'color'=>$data['color']??null,'grade'=>$data['grade']??null,'port_of_origin'=>$data['port_of_origin'],'status'=>'available']); $created[]=$data['stock_code'];}catch(\Throwable $e){$errors[]='Row '.($i+2).': '.$e->getMessage();}}
        return view('admin.bulk',compact('created','errors'));
    }
    public function bulkImages(Request $request)
    {
        $request->validate(['stock_code'=>'required|string','images'=>'required|array|min:1|max:10','images.*'=>'required|file|mimetypes:image/jpeg,image/png|max:4096']);
        $vehicle=\App\Models\Vehicle::where('stock_code',$request->stock_code)->first();
        abort_unless($vehicle,404,'No vehicle found for this stock code.');
        $start=$vehicle->images()->count();
        foreach($request->file('images') as $i=>$file){
            $path=$file->store('vehicles','public');
            \App\Models\VehicleImage::create(['vehicle_id'=>$vehicle->id,'path'=>$path,'sort_order'=>$start+$i,'is_primary'=>$start===0&&$i===0]);
        }
        return back()->with('success','Images uploaded for '.$vehicle->stock_code.'.');
    }
}
