<?php

namespace Database\Seeders;

use App\Models\{User,Setting,DestinationCountry,DestinationPort,FreightRate,Vehicle,VehicleImage,Order,Invoice,Payment,Shipment,ShipmentEvent,OrderDocument,Inquiry,NotificationLog,AuditLog,Watchlist};
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            if (Setting::query()->exists()) {
                return;
            }

            $this->seedDemoData();
        });
    }

    private function seedDemoData(): void
    {
        Setting::create(['usd_to_ugx'=>3700,'hold_hours'=>48,'company_name'=>'RoadSter Logistics','company_address'=>'Plot 12 Kampala Road, Kampala, Uganda','company_phone'=>'+256 700 000 000','company_email'=>'hello@roadsterlogistics.com','whatsapp'=>'+256700000000','bank_details'=>"Bank: KCB Bank Uganda\nAccount: 1234567890\nBranch: Kampala Road"]);
        $staff = [
            ['super_admin','Admin Mugisha','admin@roadster.com','+256700000001','UG'],
            ['inventory_manager','Nakato Sarah','inventory@roadster.com','+256700000002','UG'],
            ['sales','Okello Peter','sales@roadster.com','+256700000003','UG'],
            ['finance','Tumusiime Ruth','finance@roadster.com','+256700000004','UG'],
            ['logistics','Ssemakula John','logistics@roadster.com','+256700000005','UG'],
        ];
        foreach ($staff as [$role,$name,$email,$phone,$country]) {
            User::create(['name'=>$name,'email'=>$email,'password'=>Hash::make('password'),'role'=>$role,'phone'=>$phone,'country'=>$country,'status'=>'active','privacy_consent'=>true,'privacy_consent_at'=>now()]);
        }
        $buyers = [
            ['Mugisha Brian','mugisha@example.com','+256701111111','UG'],['Namukasa Joan','joan@example.com','+256702222222','UG'],['Kamau James','kamau@example.com','+254701234567','KE'],['Wanjiru Grace','wanjiru@example.com','+254702345678','KE'],['Juma Hassan','juma@example.com','+255712345678','TZ'],['Mushi Elizabeth','mushi@example.com','+255713456789','TZ'],
            ['Nakato Sarah','nakato@example.com','+256703333333','UG'],['Okello Peter','buyer.okello@example.com','+256704444444','UG'],['Tumusiime Ruth','buyer.ruth@example.com','+256705555555','UG'],['Ssemakula John','john.buyer@example.com','+256706666666','UG'],['Auma Mercy','mercy@example.com','+256707777777','UG'],['Mwangi Peter','mwangi@example.com','+254703456789','KE'],
        ];
        foreach ($buyers as [$name,$email,$phone,$country]) {
            User::create(['name'=>$name,'email'=>$email,'password'=>Hash::make('password'),'role'=>'buyer','phone'=>$phone,'country'=>$country,'status'=>'active','privacy_consent'=>true,'privacy_consent_at'=>now()]);
        }
        $countryData = [
            ['Uganda','UG',"Maximum vehicle age: 15 years. Inland delivery via Mombasa or Dar es Salaam to Kampala.",15,true],
            ['Kenya','KE',"Maximum vehicle age: 8 years. Collection and delivery in Mombasa.",8,true],
            ['Tanzania','TZ',"Maximum vehicle age: 10 years. Collection in Dar es Salaam.",10,true],
            ['Rwanda','RW',"Maximum vehicle age: 15 years. Transit via Mombasa.",15,true],
            ['Zambia','ZM',"Maximum vehicle age: 15 years. Transit via Dar es Salaam.",15,true],
        ];
        foreach ($countryData as [$name,$code,$notes,$age,$insp]) {
            $country = DestinationCountry::create(['name'=>$name,'code'=>$code,'import_notes'=>$notes,'max_vehicle_age_years'=>$age,'requires_preexport_inspection'=>$insp]);
            $ports = match($code) {'UG'=>['Mombasa','Dar es Salaam'],'KE'=>['Mombasa'],'TZ'=>['Dar es Salaam'],'RW'=>['Mombasa'],'ZM'=>['Dar es Salaam'],};
            foreach ($ports as $portName) DestinationPort::create(['country_id'=>$country->id,'name'=>$portName]);
        }
        $portIds = DestinationPort::pluck('id');
        foreach (['Yokohama','Nagoya','Osaka','Kobe'] as $origin) {
            foreach ($portIds as $portId) foreach (['roro','container'] as $method) {
                FreightRate::create(['origin_port'=>$origin,'destination_port_id'=>$portId,'shipping_method'=>$method,'freight_usd'=>$method==='roro'?rand(950,1450):rand(1450,2200),'insurance_percent'=>3,'is_active'=>true]);
            }
        }
        $models = [
            'Toyota'=>['Land Cruiser Prado','Hilux','Harrier','Corolla Fielder','Allion','Premio','Noah','Vitz','RAV4'],
            'Subaru'=>['Forester','Outback','XV'],'Nissan'=>['X-Trail','Note','Serena'],'Mazda'=>['CX-5','Demio','Axela'],'Honda'=>['Fit','Vezel','CR-V'],'Mitsubishi'=>['Pajero','Outlander','Canter'],
        ];
        $catalogPhotos = config('vehicle_photos', []);
        $statuses=['available','available','available','available','reserved','sold','shipping','delivered'];
        $dir = storage_path('app/public/vehicles'); if (!File::isDirectory($dir)) File::makeDirectory($dir,0755,true);
        $vehicleId=1;
        foreach ($models as $make=>$makeModels) {
            foreach ($makeModels as $model) {
                for ($n=1;$n<=3 && $vehicleId<=40;$n++,$vehicleId++) {
                    $year=rand(2008,2022); $price=rand(2500,38000);
                    $vehicle=Vehicle::create(['stock_code'=>sprintf('RS-%04d',$vehicleId),'chassis_number'=>sprintf('%s%06d',substr(str_replace(' ','',$make),0,2),100000+$vehicleId),'make'=>$make,'model'=>$model,'year'=>$year,'price_usd'=>$price,'mileage_km'=>rand(28000,145000),'transmission'=>rand(0,1)?'Automatic':'Manual','fuel_type'=>rand(0,1)?'Petrol':'Hybrid','drive_type'=>rand(0,1)?'2WD':'4WD','body_style'=>str_contains($model,'Hilux')||str_contains($model,'Canter')?'Pickup':'SUV','engine_cc'=>rand(1500,3500),'color'=>['White','Black','Silver','Blue','Pearl White'][rand(0,4)],'grade'=>['A','B','R','S'][rand(0,3)],'auction_notes'=>'Clean auction grade with documented service history and minor cosmetic wear.','inspection_sheet_path'=>null,'port_of_origin'=>['Yokohama','Nagoya','Osaka','Kobe'][rand(0,3)],'status'=>$statuses[rand(0,count($statuses)-1)],'is_featured'=>false]);
                    $photo = $catalogPhotos[$make][$model] ?? null;
                    if ($photo) {
                        VehicleImage::create(['vehicle_id'=>$vehicle->id,'path'=>'images/vehicles/'.$photo,'sort_order'=>1,'is_primary'=>true]);
                    } else {
                        for ($i=1;$i<=3;$i++) {
                            $svg='<svg xmlns="http://www.w3.org/2000/svg" width="800" height="520"><rect width="800" height="520" fill="#e8eef3"/><circle cx="620" cy="120" r="70" fill="#d6e0e7"/><path d="M110 340h580l-55-145H250z" fill="#102a43"/><rect x="190" y="195" width="410" height="145" rx="20" fill="#183b56"/><circle cx="260" cy="360" r="55" fill="#1f2937"/><circle cx="540" cy="360" r="55" fill="#1f2937"/><circle cx="260" cy="360" r="24" fill="#94a3b8"/><circle cx="540" cy="360" r="24" fill="#94a3b8"/><text x="400" y="470" text-anchor="middle" font-family="Arial" font-size="28" fill="#334155">'.$make.' '.$model.' '.$i.'</text></svg>';
                            $path="vehicles/{$vehicle->stock_code}-{$i}.svg"; File::put(storage_path('app/public/'.$path),$svg); VehicleImage::create(['vehicle_id'=>$vehicle->id,'path'=>$path,'sort_order'=>$i,'is_primary'=>$i===1]);
                        }
                    }
                }
            }
        }
        $this->call(VehiclePhotoSeeder::class);
        $buyerIds=User::where('role','buyer')->pluck('id'); $vehicles=Vehicle::orderBy('id')->get();
        $statuses=['reserved','pending_payment','paid','shipping','delivered','cancelled'];
        foreach (range(1,15) as $i) {
            $vehicle=$vehicles[$i-1]; $port=DestinationPort::find(rand(1,DestinationPort::count())); $buyer=$buyerIds[(($i-1)%$buyerIds->count())];
            $freight=rand(900,2100); $insurance=round($vehicle->price_usd*.03,2); $total=(float)$vehicle->price_usd+$freight+$insurance;
            $orderStatus=$statuses[($i-1)%count($statuses)];
            $order=Order::create(['order_number'=>'RST-'.date('Y').'-'.str_pad((string)$i,5,'0',STR_PAD_LEFT),'buyer_id'=>$buyer,'vehicle_id'=>$vehicle->id,'destination_port_id'=>$port->id,'shipping_method'=>$i%2?'roro':'container','vehicle_price_usd'=>$vehicle->price_usd,'freight_usd'=>$freight,'insurance_usd'=>$insurance,'total_usd'=>$total,'incoterm'=>$i%3?'CIF':'FOB','order_status'=>$orderStatus,'hold_expires_at'=>$orderStatus==='reserved'?now()->addHours(48):null,'notes'=>'Demo order generated for project testing.']);
            Invoice::create(['order_id'=>$order->id,'invoice_number'=>'PI-'.$order->order_number,'type'=>'proforma','issued_at'=>now()->subDays(rand(1,30)),'items'=>[['description'=>$vehicle->make.' '.$vehicle->model,'amount_usd'=>$vehicle->price_usd],['description'=>'Freight','amount_usd'=>$freight],['description'=>'Insurance','amount_usd'=>$insurance]],'total_usd'=>$total]);
            if (in_array($orderStatus,['pending_payment','paid','shipping','delivered'])) {
                $paid=$orderStatus==='pending_payment'?round($total*.35,2):$total;
                Payment::create(['order_id'=>$order->id,'amount_usd'=>$paid,'method'=>['bank_transfer','mobile_money','card'][rand(0,2)],'reference'=>'DEMO-'.rand(10000,99999),'proof_path'=>null,'status'=>$paid==$total?'verified':'pending','verified_by'=>$paid==$total?User::where('role','finance')->first()->id:null,'verified_at'=>$paid==$total?now()->subDays(rand(1,10)):null]);
            }
            if (in_array($orderStatus,['paid','shipping','delivered'])) {
                $shipment=Shipment::create(['order_id'=>$order->id,'vessel_name'=>'MV Sakura Spirit','voyage_or_container_no'=>'VY'.rand(100,999),'etd'=>now()->addDays(rand(3,15)),'eta'=>now()->addDays(rand(25,45)),'status'=>$orderStatus==='delivered'?'Customs Cleared & Released for Delivery':'In Transit']);
                foreach (['Order Confirmed & Payment Verified','Pre-Export Inspection & Yard Prep','Booked on Vessel / Container Assigned','Departed Origin Port','In Transit'] as $idx=>$milestone) ShipmentEvent::create(['shipment_id'=>$shipment->id,'milestone'=>$milestone,'note'=>'Milestone updated during demo operations.','occurred_at'=>now()->subDays(20-$idx*3),'created_by'=>User::where('role','logistics')->first()->id]);
            }
        }
        foreach (range(1,8) as $i) {
            $buyer=User::where('role','buyer')->skip(($i-1)%12)->first();
            $vehicle=$vehicles[$i+4];
            Inquiry::create(['user_id'=>$buyer->id,'vehicle_id'=>$vehicle->id,'name'=>$buyer->name,'email'=>$buyer->email,'phone'=>$buyer->phone,'message'=>'Is this vehicle available and can you confirm the final landed cost?','status'=>'open','assigned_to'=>User::where('role','sales')->first()->id]);
        }
        foreach ($buyerIds as $buyerId) {
            NotificationLog::create(['user_id'=>$buyerId,'channel'=>'log','subject'=>'Welcome to RoadSter Logistics','body'=>'Your account is ready. Browse stock, reserve a vehicle, and track your orders.','sent_at'=>now()]);
            $watched=$vehicles[rand(0,39)];
            Watchlist::create(['user_id'=>$buyerId,'vehicle_id'=>$watched->id,'last_known_price'=>$watched->price_usd]);
        }
        AuditLog::create(['user_id'=>1,'action'=>'seed_database','subject_type'=>'System','subject_id'=>null,'old_values'=>null,'new_values'=>['seed'=>'complete'],'created_at'=>now()]);
    }
}
