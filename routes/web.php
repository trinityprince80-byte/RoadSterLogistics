<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\{PublicController,AuthController,DashboardController,VehicleController,OrderController,PaymentController,ShipmentController,InquiryController,AdminController};

Route::get('/',[PublicController::class,'home'])->name('home');
Route::get('/stock',[PublicController::class,'stock'])->name('stock');
Route::get('/vehicles/{vehicle}',[PublicController::class,'vehicle'])->whereNumber('vehicle')->name('vehicle.show');
Route::post('/vehicles/{vehicle}/inquiry',[PublicController::class,'inquiry'])->middleware('throttle:10,1')->name('vehicle.inquiry');
Route::post('/inquiry',[PublicController::class,'inquiry'])->middleware('throttle:10,1')->name('inquiry.general');
Route::get('/calculator',[PublicController::class,'calculator'])->name('calculator');
Route::get('/track-order',[PublicController::class,'track'])->name('track');
Route::post('/track-order',[PublicController::class,'trackSubmit'])->middleware('throttle:10,1')->name('track.submit');
Route::get('/contact',[PublicController::class,'contact'])->name('contact');
Route::post('/currency',[PublicController::class,'currency'])->name('currency');

Route::middleware('guest')->group(function(){
    Route::get('/login',[AuthController::class,'showLogin'])->name('login');
    Route::post('/login',[AuthController::class,'login'])->middleware('throttle:5,1')->name('login.submit');
    Route::get('/register',[AuthController::class,'showRegister'])->name('register');
    Route::post('/register',[AuthController::class,'register'])->middleware('throttle:5,1')->name('register.submit');
});
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function(){
    Route::get('/vehicles/{vehicle}/inspection',function(\App\Models\Vehicle $vehicle){
        $user=Auth::user();
        abort_unless(in_array($user->role,['super_admin','inventory_manager','sales'],true)||($user->role==='buyer'&&$vehicle->orders()->where('buyer_id',$user->id)->exists()),403);
        abort_unless($vehicle->inspection_sheet_path,404);
        return \Illuminate\Support\Facades\Storage::disk('private')->download($vehicle->inspection_sheet_path);
    })->name('inspection.download');
    Route::get('/dashboard',[DashboardController::class,'index'])->name('dashboard');
    Route::get('/orders',[OrderController::class,'index'])->name('orders.index');
    Route::get('/orders/{order}',[OrderController::class,'show'])->name('orders.show');
    Route::post('/vehicles/{vehicle}/reserve',[OrderController::class,'reserve'])->name('orders.reserve');
    Route::post('/orders/{order}/payments',[PaymentController::class,'submit'])->name('payments.submit');
    Route::get('/notifications',function(){ $notifications=\App\Models\NotificationLog::where('user_id',Auth::id())->latest()->paginate(20); return view('account.notifications',compact('notifications')); })->name('notifications');
    Route::get('/watchlist',function(){ $watchlist=\App\Models\Watchlist::with('vehicle.images')->where('user_id',Auth::id())->paginate(12); return view('account.watchlist',compact('watchlist')); })->name('watchlist');
    Route::post('/watchlist/{vehicle}',function(\App\Models\Vehicle $vehicle){ \App\Models\Watchlist::firstOrCreate(['user_id'=>Auth::id(),'vehicle_id'=>$vehicle->id],['last_known_price'=>$vehicle->price_usd]); return back()->with('success','Added to watchlist.'); })->name('watchlist.toggle');
    Route::delete('/watchlist/{vehicle}',function(\App\Models\Vehicle $vehicle){ \App\Models\Watchlist::where('user_id',Auth::id())->where('vehicle_id',$vehicle->id)->delete(); return back()->with('success','Removed from watchlist.'); });
    Route::get('/profile',fn()=>view('account.profile'))->name('profile');
    Route::get('/invoices/{invoice}/print',function(\App\Models\Invoice $invoice){
        $user=Auth::user(); abort_unless($user->role!=='buyer'||$invoice->order->buyer_id===$user->id,403);
        return view('invoices.print',compact('invoice'));
    })->name('invoices.print');

    Route::get('/documents/{document}/download',function(\App\Models\OrderDocument $document){
        $user=Auth::user(); abort_unless($user->role!=='buyer'||($document->visible_to_buyer&&$document->order->buyer_id===$user->id),403);
        return \Illuminate\Support\Facades\Storage::disk('private')->download($document->file_path);
    })->name('documents.download');
    Route::get('/payment-proofs/{payment}',function(\App\Models\Payment $payment){
        abort_unless(in_array(Auth::user()->role,['finance','super_admin']),403); abort_unless($payment->proof_path,404);
        return \Illuminate\Support\Facades\Storage::disk('private')->download($payment->proof_path);
    })->name('payments.proof');

    Route::middleware('role:finance,super_admin')->group(function(){
        Route::get('/finance/payments',[PaymentController::class,'queue'])->name('payments.queue');
        Route::post('/finance/payments/{payment}/verify',[PaymentController::class,'verify'])->name('payments.verify');
        Route::get('/finance/invoices',fn()=>view('invoices.index',['invoices'=>\App\Models\Invoice::with('order')->latest()->paginate(15)]))->name('invoices.index');
        Route::get('/finance/orders',fn()=>view('orders.index',['orders'=>\App\Models\Order::with(['buyer','vehicle','port'])->whereHas('payments')->latest()->paginate(15)]))->name('orders.balances');
    });

    Route::middleware('role:super_admin,inventory_manager')->group(function(){
        Route::resource('/vehicles',VehicleController::class)->except(['show'])->names(['index'=>'vehicles.index','create'=>'vehicles.create','store'=>'vehicles.store','edit'=>'vehicles.edit','update'=>'vehicles.update','destroy'=>'vehicles.destroy']);
        Route::get('/bulk-import',[AdminController::class,'bulk'])->name('bulk');
        Route::post('/bulk-import',[AdminController::class,'bulkImport'])->name('bulk.import');
        Route::get('/bulk-import/sample',fn()=>response("stock_code,chassis_number,make,model,year,price_usd,mileage_km,transmission,fuel_type,drive_type,body_style,engine_cc,color,grade,port_of_origin\nRS-DEMO,DEMO-123,Toyota,Prado,2020,18500,65000,Automatic,Petrol,4WD,SUV,2700,Black,A,Yokohama",200,['Content-Type'=>'text/csv','Content-Disposition'=>'attachment; filename=vehicles-template.csv']))->name('bulk.sample');
        Route::get('/inventory/images',fn()=>view('vehicles.images',['vehicles'=>\App\Models\Vehicle::with('images')->latest()->paginate(12)]))->name('images');
        Route::post('/images/bulk',[AdminController::class,'bulkImages'])->name('images.bulk');
    });

    Route::middleware('role:super_admin,sales')->group(function(){
        Route::get('/inquiries',[InquiryController::class,'index'])->name('inquiries.index');
        Route::get('/inquiries/{inquiry}',[InquiryController::class,'show'])->name('inquiries.show');
        Route::post('/inquiries/{inquiry}/reply',[InquiryController::class,'reply'])->name('inquiries.reply');
        Route::get('/buyers',fn()=>view('admin.users',['users'=>\App\Models\User::where('role','buyer')->latest()->paginate(15)]))->name('buyers');
    });

    Route::middleware('role:super_admin,logistics')->group(function(){
        Route::get('/shipments',[ShipmentController::class,'index'])->name('shipments.index');
        Route::post('/shipments/{shipment}',[ShipmentController::class,'update'])->name('shipments.update');
        Route::get('/documents',fn()=>view('documents.index',['documents'=>\App\Models\OrderDocument::with('order')->latest()->paginate(15)]))->name('documents.index');
        Route::post('/documents',function(\Illuminate\Http\Request $request){
            $request->validate(['order_id'=>'required|exists:orders,id','type'=>'required','issue_date'=>'nullable|date','file'=>'required|file|mimes:pdf,jpg,jpeg,png|max:4096','visible_to_buyer'=>'boolean']);
            $path=$request->file('file')->store('order-documents','private');
            \App\Models\OrderDocument::create(['order_id'=>$request->order_id,'type'=>$request->type,'file_path'=>$path,'issue_date'=>$request->issue_date,'uploaded_by'=>Auth::id(),'visible_to_buyer'=>$request->boolean('visible_to_buyer')]);
            return back()->with('success','Document uploaded.');
        })->name('documents.store');
    });

    Route::middleware('role:super_admin')->group(function(){
        Route::get('/admin/countries',[AdminController::class,'countries'])->name('admin.countries');
        Route::get('/admin/ports',[AdminController::class,'ports'])->name('admin.ports');
        Route::get('/admin/rates',[AdminController::class,'rates'])->name('admin.rates');
        Route::get('/admin/users',[AdminController::class,'users'])->name('admin.users');
        Route::post('/admin/users/{user}',[AdminController::class,'updateUser'])->name('admin.users.update');
        Route::get('/admin/settings',[AdminController::class,'settings'])->name('admin.settings');
        Route::post('/admin/settings',[AdminController::class,'updateSettings'])->name('admin.settings.update');
        Route::get('/admin/audit',[AdminController::class,'audit'])->name('admin.audit');
        Route::post('/admin/countries',function(\Illuminate\Http\Request $request){ $request->validate(['name'=>'required','code'=>'required|size:2|unique:destination_countries,code','import_notes'=>'nullable','max_vehicle_age_years'=>'nullable|integer','requires_preexport_inspection'=>'boolean']); \App\Models\DestinationCountry::create($request->all()); return back()->with('success','Country added.'); })->name('admin.countries.store');
        Route::post('/admin/ports',function(\Illuminate\Http\Request $request){ $request->validate(['country_id'=>'required|exists:destination_countries,id','name'=>'required']); \App\Models\DestinationPort::create($request->only(['country_id','name'])); return back()->with('success','Port added.'); })->name('admin.ports.store');
        Route::post('/admin/rates',function(\Illuminate\Http\Request $request){ $request->validate(['origin_port'=>'required','destination_port_id'=>'required|exists:destination_ports,id','shipping_method'=>'required|in:roro,container','freight_usd'=>'required|numeric','insurance_percent'=>'required|numeric','is_active'=>'boolean']); \App\Models\FreightRate::create($request->all()); return back()->with('success','Freight rate added.'); })->name('admin.rates.store');
    });
});
