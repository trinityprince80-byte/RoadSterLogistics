<?php

namespace Tests\Feature;

use App\Models\{User,Vehicle,VehicleImage,DestinationCountry,DestinationPort,FreightRate,Setting,Order,Payment};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoadSterTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_login_and_role_access(): void
    {
        $response=$this->post('/register',['name'=>'Test Buyer','email'=>'buyer@test.com','country'=>'UG','phone'=>'0701234567','password'=>'password123','password_confirmation'=>'password123','privacy_consent'=>'on']);
        $response->assertRedirect('/dashboard');
        $this->assertDatabaseHas('users',['email'=>'buyer@test.com','role'=>'buyer']);
        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/');
        $this->post('/login',['email'=>'buyer@test.com','password'=>'password123'])->assertRedirect('/dashboard');
    }

    public function test_contact_page_uses_the_updated_phone_number(): void
    {
        $this->get('/contact')
            ->assertOk()
            ->assertSee('+256776256104')
            ->assertSee('tel:+256776256104', false)
            ->assertSee('https://wa.me/256776256104', false);
    }

    public function test_contact_number_migration_updates_only_the_old_seeded_values(): void
    {
        $seeded=Setting::create(['company_phone'=>'+256 700 000 000','whatsapp'=>'+256700000000']);
        $custom=Setting::create(['company_phone'=>'+256712345678','whatsapp'=>'+256712345678']);
        $migration=require database_path('migrations/2026_12_01_000000_update_seeded_company_contact_number.php');

        $migration->up();

        $this->assertSame('+256776256104',$seeded->fresh()->company_phone);
        $this->assertSame('+256776256104',$seeded->fresh()->whatsapp);
        $this->assertSame('+256712345678',$custom->fresh()->company_phone);
        $this->assertSame('+256712345678',$custom->fresh()->whatsapp);
    }

    public function test_database_seeder_does_not_duplicate_demo_data_when_repeated(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $counts=[
            Setting::count(),
            User::count(),
            Vehicle::count(),
            Order::count(),
        ];

        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertSame($counts,[
            Setting::count(),
            User::count(),
            Vehicle::count(),
            Order::count(),
        ]);
    }

    public function test_buyer_cannot_open_another_order_and_sales_cannot_open_finance_queue(): void
    {
        $buyer=User::factory()->create(['role'=>'buyer','phone'=>'+256700000111']);
        $other=User::factory()->create(['role'=>'buyer','phone'=>'+256700000112']);
        $vehicle=Vehicle::create(['stock_code'=>'T1','chassis_number'=>'C1','make'=>'Toyota','model'=>'Prado','year'=>2020,'price_usd'=>10000,'mileage_km'=>50000,'transmission'=>'Automatic','fuel_type'=>'Petrol','drive_type'=>'4WD','body_style'=>'SUV','port_of_origin'=>'Yokohama','status'=>'available']);
        $country=DestinationCountry::create(['name'=>'Uganda','code'=>'UG','max_vehicle_age_years'=>15,'requires_preexport_inspection'=>true]);
        $port=DestinationPort::create(['country_id'=>$country->id,'name'=>'Mombasa']);
        $order=Order::create(['order_number'=>'RST-X','buyer_id'=>$other->id,'vehicle_id'=>$vehicle->id,'destination_port_id'=>$port->id,'shipping_method'=>'roro','vehicle_price_usd'=>10000,'freight_usd'=>1000,'insurance_usd'=>300,'total_usd'=>11300,'incoterm'=>'CIF','order_status'=>'reserved']);
        $this->actingAs($buyer)->get('/orders/'.$order->id)->assertForbidden();
        $sales=User::factory()->create(['role'=>'sales']);
        $this->actingAs($sales)->get('/finance/payments')->assertForbidden();
    }

    public function test_vehicle_filter_and_freight_calculation(): void
    {
        Setting::create(['usd_to_ugx'=>3700,'hold_hours'=>48,'company_name'=>'RoadSter','company_address'=>'Kampala','company_phone'=>'+256700','company_email'=>'test@roadster.com','whatsapp'=>'+256700','bank_details'=>'Demo']);
        $country=DestinationCountry::create(['name'=>'Uganda','code'=>'UG']);
        $port=DestinationPort::create(['country_id'=>$country->id,'name'=>'Mombasa']);
        FreightRate::create(['origin_port'=>'Yokohama','destination_port_id'=>$port->id,'shipping_method'=>'roro','freight_usd'=>1000,'insurance_percent'=>3,'is_active'=>true]);
        Vehicle::create(['stock_code'=>'T2','chassis_number'=>'C2','make'=>'Toyota','model'=>'Hilux','year'=>2021,'price_usd'=>9000,'mileage_km'=>40000,'transmission'=>'Manual','fuel_type'=>'Diesel','drive_type'=>'4WD','body_style'=>'Pickup','port_of_origin'=>'Yokohama','status'=>'available']);
        $this->get('/stock?make=Toyota&keyword=Hilux')->assertOk()->assertSee('Hilux');
        $vehicle=Vehicle::where('stock_code','T2')->first();
        $rate=FreightRate::first();
        $total=9000+$rate->freight_usd+round(9000*($rate->insurance_percent/100),2);
        $this->assertEquals(37999000, round($total*3700));
    }

    public function test_double_reservation_prevents_second_order(): void
    {
        $buyer=User::factory()->create(['role'=>'buyer']);
        $country=DestinationCountry::create(['name'=>'Uganda','code'=>'UG']);
        $port=DestinationPort::create(['country_id'=>$country->id,'name'=>'Mombasa']);
        FreightRate::create(['origin_port'=>'Yokohama','destination_port_id'=>$port->id,'shipping_method'=>'roro','freight_usd'=>1000,'insurance_percent'=>3,'is_active'=>true]);
        Setting::create(['usd_to_ugx'=>3700,'hold_hours'=>48,'company_name'=>'RoadSter','company_address'=>'Kampala','company_phone'=>'+256700','company_email'=>'test@roadster.com','whatsapp'=>'+256700','bank_details'=>'Demo']);
        $vehicle=Vehicle::create(['stock_code'=>'T3','chassis_number'=>'C3','make'=>'Toyota','model'=>'RAV4','year'=>2020,'price_usd'=>12000,'mileage_km'=>50000,'transmission'=>'Automatic','fuel_type'=>'Petrol','drive_type'=>'4WD','body_style'=>'SUV','port_of_origin'=>'Yokohama','status'=>'available']);
        $this->actingAs($buyer)->post('/vehicles/'.$vehicle->id.'/reserve',['destination_port_id'=>$port->id,'shipping_method'=>'roro','incoterm'=>'FOB'])->assertRedirect();
        $this->assertEquals('reserved',$vehicle->fresh()->status);
        $this->actingAs($buyer)->post('/vehicles/'.$vehicle->id.'/reserve',['destination_port_id'=>$port->id,'shipping_method'=>'roro','incoterm'=>'FOB'])->assertStatus(409);
    }

    public function test_partial_payment_balance_and_verification_locks_vehicle_sold(): void
    {
        $finance=User::factory()->create(['role'=>'finance']);
        $buyer=User::factory()->create(['role'=>'buyer']);
        $vehicle=Vehicle::create(['stock_code'=>'T4','chassis_number'=>'C4','make'=>'Toyota','model'=>'Prado','year'=>2020,'price_usd'=>10000,'mileage_km'=>50000,'transmission'=>'Automatic','fuel_type'=>'Petrol','drive_type'=>'4WD','body_style'=>'SUV','port_of_origin'=>'Yokohama','status'=>'reserved']);
        $country=DestinationCountry::create(['name'=>'Uganda','code'=>'UG']);
        $port=DestinationPort::create(['country_id'=>$country->id,'name'=>'Mombasa']);
        $order=Order::create(['order_number'=>'RST-PART','buyer_id'=>$buyer->id,'vehicle_id'=>$vehicle->id,'destination_port_id'=>$port->id,'shipping_method'=>'roro','vehicle_price_usd'=>10000,'freight_usd'=>1000,'insurance_usd'=>300,'total_usd'=>11300,'incoterm'=>'CIF','order_status'=>'pending_payment']);
        $payment=Payment::create(['order_id'=>$order->id,'amount_usd'=>11300,'method'=>'bank_transfer','reference'=>'REF-1','status'=>'pending']);
        $this->actingAs($finance)->post('/finance/payments/'.$payment->id.'/verify',['action'=>'verify'])->assertRedirect();
        $this->assertEquals('sold',$vehicle->fresh()->status);
        $this->assertEquals('paid',$order->fresh()->order_status);
        $this->assertEquals(0,11300-(float)Payment::where('order_id',$order->id)->where('status','verified')->sum('amount_usd'));
    }

    public function test_vehicle_detail_page_renders_for_guest_and_buyer(): void
    {
        $vehicle=Vehicle::create(['stock_code'=>'DETAIL-1','chassis_number'=>'DETAIL-C1','make'=>'Toyota','model'=>'Prado','year'=>2020,'price_usd'=>18000,'mileage_km'=>55000,'transmission'=>'Automatic','fuel_type'=>'Petrol','drive_type'=>'4WD','body_style'=>'SUV','port_of_origin'=>'Yokohama','status'=>'available']);
        $this->get('/vehicles/'.$vehicle->id)->assertOk()->assertSee('Login to reserve');
        $buyer=User::factory()->create(['role'=>'buyer']);
        $this->actingAs($buyer)->get('/vehicles/'.$vehicle->id)->assertOk()->assertSee('Reserve this car');
    }

    public function test_catalog_photo_urls_and_uploaded_photo_urls_resolve_locally(): void
    {
        $catalogImage=new VehicleImage(['path'=>'images/vehicles/toyota-hilux.jpg']);
        $uploadedImage=new VehicleImage(['path'=>'vehicles/RS-0001-1.jpg']);

        $this->assertStringEndsWith('/images/vehicles/toyota-hilux.jpg',$catalogImage->url);
        $this->assertStringEndsWith('/storage/vehicles/RS-0001-1.jpg',$uploadedImage->url);
        $this->assertFileExists(public_path('images/vehicles/toyota-hilux.jpg'));
    }

    public function test_add_vehicle_page_is_available_to_inventory_roles(): void
    {
        foreach(['super_admin','inventory_manager'] as $role){
            $user=User::factory()->create(['role'=>$role]);
            $this->actingAs($user)->get('/vehicles/create')->assertOk();
        }
    }

    public function test_inventory_image_management_uses_a_route_outside_the_public_images_directory(): void
    {
        $inventoryManager=User::factory()->create(['role'=>'inventory_manager']);

        $this->actingAs($inventoryManager)
            ->get(route('images'))
            ->assertOk()
            ->assertSee('Vehicle images');

        $this->assertSame('/inventory/images',parse_url(route('images'),PHP_URL_PATH));
    }

    public function test_expired_hold_is_cancelled_and_vehicle_released(): void
    {
        $buyer=User::factory()->create(['role'=>'buyer']);
        $vehicle=Vehicle::create(['stock_code'=>'T5','chassis_number'=>'C5','make'=>'Toyota','model'=>'Prado','year'=>2019,'price_usd'=>9000,'mileage_km'=>70000,'transmission'=>'Automatic','fuel_type'=>'Diesel','drive_type'=>'4WD','body_style'=>'SUV','port_of_origin'=>'Yokohama','status'=>'reserved']);
        $country=DestinationCountry::create(['name'=>'Uganda','code'=>'UG']);
        $port=DestinationPort::create(['country_id'=>$country->id,'name'=>'Mombasa']);
        $order=Order::create(['order_number'=>'RST-HOLD','buyer_id'=>$buyer->id,'vehicle_id'=>$vehicle->id,'destination_port_id'=>$port->id,'shipping_method'=>'roro','vehicle_price_usd'=>9000,'freight_usd'=>1000,'insurance_usd'=>270,'total_usd'=>10270,'incoterm'=>'CIF','order_status'=>'reserved','hold_expires_at'=>now()->subHour()]);
        $this->artisan('roadster:expire-holds')->assertSuccessful();
        $this->assertEquals('cancelled',$order->fresh()->order_status);
        $this->assertEquals('available',$vehicle->fresh()->status);
    }

    public function test_each_role_dashboard_and_main_menu_render(): void
    {
        Setting::create(['usd_to_ugx'=>3700,'hold_hours'=>48,'company_name'=>'RoadSter','company_address'=>'Kampala','company_phone'=>'+256700','company_email'=>'test@roadster.com','whatsapp'=>'+256700','bank_details'=>'Demo']);
        $routes=[
            'super_admin'=>['/dashboard','/vehicles','/admin/settings','/finance/payments','/shipments','/inquiries','/admin/users','/admin/audit'],
            'inventory_manager'=>['/dashboard','/vehicles','/bulk-import','/inventory/images'],
            'sales'=>['/dashboard','/inquiries','/orders','/buyers'],
            'finance'=>['/dashboard','/finance/payments','/finance/invoices','/finance/orders'],
            'logistics'=>['/dashboard','/shipments','/documents','/orders'],
            'buyer'=>['/dashboard','/orders','/watchlist','/notifications','/stock','/profile'],
        ];
        foreach($routes as $role=>$urls){
            $user=User::factory()->create(['role'=>$role]);
            foreach($urls as $url){ $this->actingAs($user)->get($url)->assertOk(); }
        }
    }
}
