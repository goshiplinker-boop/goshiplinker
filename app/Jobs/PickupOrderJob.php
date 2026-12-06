<?php

namespace App\Jobs;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Bus\Queueable;
use App\Http\Controllers\Seller\Couriers\Fulfillment\AssignTrackingNumber;

class PickupOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function handle(): void
    {
        $companyId = $this->data['company_id'];
        $manifest_id = $this->data['manifest_id'];
        $courier_id = $this->data['courier_id'];
        $location_id = $this->data['pickup_location_id'] ?? 0;
        $pickupService = new AssignTrackingNumber();
        try {            
            $pickupService->pickup_create(
                $manifest_id,
                $courier_id,
                $companyId,
                $location_id
            );           
        } catch (\Exception $e) {           
            \Log::error("Failed to generate pickup  for manifest id  {$manifest_id}: {$e->getMessage()}");
        }

         
    }
    
}
