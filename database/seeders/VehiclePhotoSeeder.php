<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class VehiclePhotoSeeder extends Seeder
{
    public function run(): void
    {
        $photos=config('vehicle_photos',[]);
        $featuredVehicleIds=[1,4,7,10,16,28,37,40];
        $stockCodes=array_map(fn($id)=>sprintf('RS-%04d',$id),range(1,40));

        foreach (Vehicle::whereIn('stock_code',$stockCodes)->get() as $vehicle) {
            $filename=$photos[$vehicle->make][$vehicle->model] ?? null;
            if (!$filename) {
                continue;
            }

            $path='images/vehicles/'.$filename;
            $hasOtherPhotos=$vehicle->images()
                ->where('path','!=',$path)
                ->whereNotLike('path','vehicles/RS-%.svg')
                ->exists();
            $placeholders=$vehicle->images()->where('path','like','vehicles/RS-%.svg');

            if ($hasOtherPhotos) {
                $placeholders->delete();
            } else {
                $image=$vehicle->images()->where('path',$path)->first()
                    ?? $vehicle->images()->where('path','like','vehicles/RS-%.svg')->orderBy('sort_order')->first();

                if ($image) {
                    $image->update(['path'=>$path,'sort_order'=>1,'is_primary'=>true]);
                } else {
                    $vehicle->images()->create(['path'=>$path,'sort_order'=>1,'is_primary'=>true]);
                }

                $vehicle->images()->where('path','like','vehicles/RS-%.svg')->delete();
            }

            $vehicle->update([
                'is_featured'=>in_array((int) substr($vehicle->stock_code,3),$featuredVehicleIds,true),
            ]);
        }
    }
}
