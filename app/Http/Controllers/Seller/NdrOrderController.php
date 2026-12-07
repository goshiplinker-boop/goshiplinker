<?php
namespace App\Http\Controllers\Seller;
use App\Http\Controllers\Controller;
use App\Models\ChannelSetting;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\PickupLocation;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Services\OrderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Models\CourierSetting;
use App\Models\ShipmentInfo;
use App\Models\NdrOrderHistory;
use App\Models\Courier;
use App\Models\ShipmentStatus;
use App\Models\ManageTrackingPage;
use Illuminate\Support\Facades\Cache;
use App\Models\OrderCourierResponse;
use App\Models\Company;
class NdrOrderController extends Controller
{
    public function index(Request $request)
    {
        $companyId = session("company_id");
        $limit = $request->input('limit', default_pagination_limit());        
       // return $request->all();
        if ($limit <= 0 || $limit > 500) {
            $limit = default_pagination_limit();
        }
        if ($request->has('clear_filters') && $request->get('clear_filters') == 1) {
            $tab = $request->tab ?? "und";
            session()->forget('order_filters_'.$companyId);
            return redirect()->route('ndr_orders_list', ['tab' => $tab,'limit' => $limit]);
        }      
        // Persist filters in session for POST requests
        if ($request->isMethod('post')) {
            session(['order_filters_'.$companyId => $request->all()]);            
            $tab = $request->tab ?? "und"; 
            $is_filter=0;
            foreach($request->all() as $filter_key=>$filter){
                if($filter_key=='_token' || $filter_key=='tab'){
                    continue;
                }
                if(!empty($filter)){
                    $is_filter = 1;
                }
            }
            if($is_filter==0){
                session()->forget('order_filters_'.$companyId);
            }
            return redirect()->route('ndr_orders_list', ['tab' => $tab,'limit' => $limit]); // Pass query params correctly
        }
        // Retrieve filters from session or request
        $filters = session('order_filters_'.$companyId, $request->all());
        $tab = $request->tab ?? 'und';
        $filters['tab'] = $tab;
        $filters['date_type'] = $filters['date_type'] ?? 'customer_order_date';        
        if(isset($request->startDate)){
            $filters['startDate'] = $request->startDate ?? null;
        }else{
            $fromDate = Carbon::now()->subDays(30)->format('Y-m-d H:i:s');
            $filters['startDate'] =$fromDate;
        }
        if(isset($request->endDate)){
            $filters['endDate'] = isset($request->endDate) ? $request->endDate . " 23:59:59" : null;
        }
    
        // Query filters based on tab selection
        $queryFilters = ['o.company_id' => $companyId] + $this->getTabFilters($tab);
      
        $ordersQuery = $this->getOrdersQuery($queryFilters, $tab, $filters);        

        $orders = $ordersQuery
            ->paginate($limit)
            ->appends(['limit' => $limit])
            ->appends($request->except('page'));  
       
        $orderNdrHistories = collect();
       
        $pageOrderIds = $orders->getCollection()->pluck('id')->filter();

        if ($pageOrderIds->isNotEmpty()) {
            $orderNdrHistories = NdrOrderHistory::where('company_id', $companyId)
                ->whereIn('order_id', $pageOrderIds)
                ->orderByDesc('created_at')
                ->get()
                ->groupBy('order_id');
        }
        // Fetch order counts
        
        $counts = $this->getOrderCounts($companyId, $filters,$tab);
        $aggrigation_couriers = config('app.aggrigation_couriers');

        $agg_couriers = DB::table('order_courier_responses as ocr')
            ->select('ocr.courier_code', 'ocr.courier_name')
            ->join('orders as ao', 'ao.id', '=', 'ocr.order_id')
            ->where('ao.company_id', $companyId)
            ->whereIn("ocr.courier_code", $aggrigation_couriers)
            ->whereNotNull('ocr.courier_name')
            ->distinct()
            ->orderBy('ocr.courier_code')
            ->orderBy('ocr.courier_name')
            ->get()
            ->groupBy('courier_code');

        // Fetch supporting data
        $pickup_address = PickupLocation::where("status", 1)->where("company_id", $companyId)->get();
        $all_couriers = CourierSetting::where("status", 1)->where("company_id", $companyId)->get()->keyBy('courier_id');
        $all_channels = ChannelSetting::where("status", 1)->where("company_id", $companyId)->get()->keyBy('channel_id');
        $statuses = OrderStatus::where("status", 1)->get();
        $shipment_statuses = DB::table('shipment_statuses')
            ->where('status', 1)
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->code => (array) $item];
            })
            ->toArray();
        $manageTracking = ManageTrackingPage::where("status", 1)->where("company_id", $companyId)->first();
        $parent_shipment_statuses = ShipmentStatus::whereColumn('parent_code', 'code')
            ->where('status', '1')
            ->pluck('name','parent_code');
    
        
        $customer_order_histories = array(
            "1"=>"1",
            "2"=>"2",
            "3"=>"3",
            "4"=>"Mora than 3",
        );   
        $orderweights = array(
            "0-0.25"=>"0 Grams - 250 Grams",
            "0.25-0.5"=>"250 Grams - 500 Grams",
            "0.5-1"=>"500 Grams - 1 Kilogram",
            "1-2"=>"1 Kilograms - 2 Kilograms",
            "2-5"=>"2 Kilograms - 5 Kilograms",
            "5"=>"More than 5 Kilograms",
        );  
        $shipping_calculate_couriers = explode(',', env('SHIPPING_CALCULATE_COURIERS'));
        $ndr_couriers = $this->ndrCouriers();
        $ndr_action_config = $this->ndrActionConfig($ndr_couriers);
        $ndr_submit_methods = $this->ndrSubmitMethods($ndr_couriers);
        $order_filters = session('order_filters_'.$companyId,[]);
        $custom_channel = 0;
        if($all_channels){
            foreach($all_channels as $all_channel){
                if($all_channel['channel_code']=='custom' && $all_channel['status']==1){
                    $custom_channel = 1;
                    break;
                }

            }
            
        }
        $company = Company::select('vas')->find($companyId); 
        $vas = $company->vas ?? [];
        return view("seller.ndr.index", [
            "orders" => $orders,
            "counts" => $counts,
            "tab" => $tab,
            "manageTracking" => $manageTracking,
            "filters" => $filters,
            "all_locations" => $pickup_address,
            "all_couriers" => $all_couriers,
            "all_channels" => $all_channels,
            "exist_custom_channel" => $custom_channel,
            "statuses"=>$statuses,
            "customer_order_histories"=>$customer_order_histories,
            "orderweights"=>$orderweights, 
            "order_filters"=>$order_filters,
            "shipment_statuses"=>$shipment_statuses,
            "parent_shipment_statuses"=>$parent_shipment_statuses,
            "shipping_calculate_couriers"=>$shipping_calculate_couriers,
            "company_id" => $companyId,
            "agg_couriers" => $agg_couriers,
            "page_size"=>$limit,
            "orderNdrHistories" => $orderNdrHistories,
            "ndr_couriers" => $ndr_couriers,
            "ndr_action_config" => $ndr_action_config,
            "ndr_submit_methods" => $ndr_submit_methods,
            "vas"=>$vas

        ]);
    }

    private function ndrCouriers(): array
    {
        return array_values(array_filter(array_map(
            fn ($courier) => strtolower(trim($courier)),
            explode(',', env('NDR_COURIERS', ''))
        )));
    }

    private function ndrActionConfig(array $ndrCouriers): array
    {
        $config = [];

        foreach ($ndrCouriers as $courier) {
            $envKey = 'NDR_ACTIONS_'.strtoupper(str_replace(['-', ' '], '_', $courier));
            $actions = array_filter(array_map(
                fn ($action) => strtolower(trim($action)),
                explode(',', env($envKey, 'reattempt,preferred_date'))
            ));

            $config[$courier] = array_values(array_unique($actions));
        }

        return $config;
    }

    private function ndrSubmitMethods(array $ndrCouriers): array
    {
        $methods = [];

        foreach ($ndrCouriers as $courier) {
            $class = '\App\Http\Controllers\Seller\Couriers\Fulfillment\\'
                . str_replace(' ', '', ucwords(str_replace('_', ' ', $courier)))
                . 'CourierController';

            $methods[$courier] = [];
            if (class_exists($class) && method_exists($class, 'ndrReattempt')) {
                $methods[$courier][] = 'reattempt';
            }

            if (class_exists($class) && method_exists($class, 'ndrRto')) {
                $methods[$courier][] = 'rto';
            }
        }

        return $methods;
    }
    private function getTabFilters($tab)
    {
        $und_statuses = ShipmentStatus::where('parent_code', 'UND')
            ->where('status', '1')
            ->pluck('code')
            ->toArray();
        return match ($tab) {
            "und" => ['si.current_status' => $und_statuses],
            "rto" => ['si.current_status' => ['RTO','RTOD']],
            "del" => ['si.current_status' => 'DEL'],
            default => []
        };
    }
    
    
    private function applyFilters($query, $filters, $tab)
    {
        /* Date filters */
        if($filters['date_type']=='order_sync_date'){
            if (!empty($filters['startDate'])) {
                $query->where('o.created_at', '>=', $filters['startDate']);
            }

            if (!empty($filters['endDate'])) {
                $query->where('o.created_at', '<=', $filters['endDate'].' 23:59:59');
            }

        }elseif($filters['date_type']=='courier_booking_date'){
            if (!empty($filters['startDate'])) {
                $query->where('si.created_at', '>=', $filters['startDate']);
            }
            if (!empty($filters['endDate'])) {
                $query->where('si.created_at', '<=', $filters['endDate'].' 23:59:59');
            }
            
        }else{
            if (!empty($filters['startDate'])) {
                $query->where('o.channel_order_date', '>=', $filters['startDate']);
            }
            if (!empty($filters['endDate'])) {
                $query->where('o.channel_order_date', '<=', $filters['endDate'].' 23:59:59');
            }

        }
        

        /* Phone number (FIXED grouping) */
        if (!empty($filters['phone_number'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('o.s_phone', $filters['phone_number'])
                ->orWhere('o.b_phone', $filters['phone_number']);
            });
        }

        /* Payment mode */
        if (!empty($filters['payment_mode'])) {
            $query->where(
                'o.payment_mode',
                $filters['payment_mode'] === 'cod' ? '=' : '!=',
                'cod'
            );
        }

        /* Order IDs */
        if (!empty($filters['order_ids'])) {
            $orderIds = is_array($filters['order_ids'])
                ? $filters['order_ids']
                : explode(',', $filters['order_ids']);

            $query->whereIn('o.id', array_map('trim', $orderIds));
        }

        /* Vendor order numbers */
        if (!empty($filters['vendor_order_numbers'])) {
            $query->whereIn(
                'o.vendor_order_number',
                array_map('trim', explode(',', $filters['vendor_order_numbers']))
            );
        }

        /* Channel */
        if (!empty($filters['channel_id'])) {
            $query->where('o.channel_id', $filters['channel_id']);
        }

        /* Courier IDs */
        if (!empty($filters['courier_ids'])) {
            $query->whereIn(
                'si.courier_id',
                array_map('trim', explode(',', $filters['courier_ids']))
            );
        }
        if (isset($filters['label_generated']) && $filters['label_generated'] !== '') {
            $query->where('si.label_generated', (int) $filters['label_generated']);
        }
        if (isset($filters['risk_level']) && $filters['risk_level'] !== '') {
            $query->where('rr.risk_level', $filters['risk_level']);
        }

        /* Aggregator courier (FIXED) */
        if (!empty($filters['agg_courier_name'])) {
            $query->where(function ($q) use ($filters) {
                foreach ($filters['agg_courier_name'] as $code => $name) {
                    if ($name) {
                        $q->orWhere(function ($sq) use ($code, $name) {
                            $sq->where('ocr.courier_code', $code)
                            ->where('ocr.courier_name', $name);
                        });
                    }
                }
            });
        }

        /* Tracking numbers */
        if (!empty($filters['tracking_numbers'])) {
            $query->whereIn(
                'si.tracking_id',
                array_map('trim', explode(',', $filters['tracking_numbers']))
            );
        }

        /* Shipment status */
        if (!empty($filters['shipment_status_code'])) {
            $statusCodes = ShipmentStatus::where('status', 1)
                ->where('parent_code', $filters['shipment_status_code'])
                ->pluck('code')
                ->toArray();

            $query->whereIn('si.current_status', $statusCodes);
        }

        /* Pickup location */
        if (!empty($filters['pickup_location_id'])) {
            $query->where('si.pickedup_location_id', $filters['pickup_location_id']);
        }

        /* Order status */
        if (!empty($filters['order_status_codes'])) {
            $query->whereIn(
                'o.status_code',
                array_map('trim', $filters['order_status_codes'])
            );
        }

        /* SKU */
        if (!empty($filters['sku'])) {
            $query->where('op.sku', 'LIKE', "%{$filters['sku']}%");
        }

        /* Order tags */
        if (!empty($filters['order_tags'])) {
            $orderTags = array_map('trim', explode(',', $filters['order_tags']));

            $query->where(function ($q) use ($orderTags) {
                foreach ($orderTags as $tag) {
                    $q->orWhereRaw('FIND_IN_SET(?, o.order_tags)', [$tag]);
                }
            });
        }


        /* Weight range */
        if (!empty($filters['order_weight'])) {
            [$min, $max] = array_pad(explode('-', $filters['order_weight']), 2, null);

            $query->where('o.package_dead_weight', '>=', $min);

            if ($max !== null) {
                $query->where('o.package_dead_weight', '<=', $max);
            }
        }

        /* Order history (OPTIMIZED) */
        if (!empty($filters['order_history'])) {
            $query->whereHas('customer.orders', function ($q) use ($filters) {
                $filters['order_history'] <= 3
                    ? $q->havingRaw('COUNT(id) = ?', [$filters['order_history']])
                    : $q->havingRaw('COUNT(id) >= ?', [$filters['order_history']]);
            });
        }

        if (!empty($filters['ndr_reason'])) {
            $query->whereExists(function ($q) use ($filters) {
                $q->select(DB::raw(1))
                    ->from('ndr_orders_history as noh')
                    ->whereColumn('noh.order_id', 'o.id')
                    ->where('noh.ndr_reason', 'LIKE', '%'.$filters['ndr_reason'].'%');
            });
        }

        if (!empty($filters['reattempt_count'])) {
            $query->whereRaw(
                '(SELECT COUNT(*) FROM ndr_orders_history noh WHERE noh.order_id = o.id AND noh.status = ?) >= ?',
                ['REATTEMPT_REQUESTED', (int) $filters['reattempt_count']]
            );
        }

        if (!empty($filters['last_action_status'])) {
            $query->whereExists(function ($q) use ($filters) {
                $q->select(DB::raw(1))
                    ->from('ndr_orders_history as noh')
                    ->whereColumn('noh.order_id', 'o.id')
                    ->where('noh.status', $filters['last_action_status']);
            });
        }

        if (!empty($filters['action_state'])) {
            if ($filters['action_state'] === 'pending') {
                $query->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('ndr_orders_history as noh')
                        ->whereColumn('noh.order_id', 'o.id');
                });
            } elseif ($filters['action_state'] === 'taken') {
                $query->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('ndr_orders_history as noh')
                        ->whereColumn('noh.order_id', 'o.id');
                });
            }
        }

        if (!empty($filters['ndr_supported'])) {
            $ndrCouriers = $this->ndrCouriers();
            if ($filters['ndr_supported'] === 'yes') {
                $query->whereIn(DB::raw('LOWER(cos.courier_code)'), $ndrCouriers ?: ['']);
            } elseif ($filters['ndr_supported'] === 'no' && !empty($ndrCouriers)) {
                $query->whereNotIn(DB::raw('LOWER(cos.courier_code)'), $ndrCouriers);
            }
        }

        if (!empty($filters['ndr_age'])) {
            $query->whereNotNull('si.current_status_date');
            if ($filters['ndr_age'] === 'today') {
                $query->whereDate('si.current_status_date', Carbon::today());
            } elseif ($filters['ndr_age'] === '1') {
                $query->whereBetween('si.current_status_date', [
                    Carbon::today()->subDay()->startOfDay(),
                    Carbon::today()->subDay()->endOfDay(),
                ]);
            } elseif ($filters['ndr_age'] === '2') {
                $query->where('si.current_status_date', '<=', Carbon::today()->subDays(2)->endOfDay());
            } elseif ($filters['ndr_age'] === 'critical') {
                $query->where('si.current_status_date', '<=', Carbon::today()->subDays(3)->endOfDay());
            }
        }

        return $query;
    }

    private function getOrdersQuery($queryFilters, $tab, $filters)
    {
        $orders = DB::table('orders as o')
            ->select('o.*', 'cs.channel_title','cs.brand_logo', 'cs.channel_code','si.tracking_id', 'si.courier_id','rr.risk_score', 'rr.address_score', 'rr.address_quality', 'rr.delivery_probability', 'rr.grade', 'rr.risk_level', 'rr.recommended_action', 'rr.recommended_courier_id', 'rr.factors',
                    DB::raw('COALESCE(c.parent_id, si.courier_id) as parent_courier_id'),
                    'si.current_status', 'si.fulfillment_status', 'si.current_status_date',
                    'si.origin', 'si.destination', 'si.pickedup_location_id',
                    'si.pickedup_location_address', 'si.manifest_created', 'si.pickedup_date','si.label_generated',
                    'op.sku', 'op.quantity', 'op.product_name',
                    'cos.courier_title', 'cos.courier_code','ocr.courier_name as agrigation_coutier_name',
                    DB::raw('(SELECT status_name FROM order_statuses WHERE status_code = o.status_code) as status_name')               
                
            )
            ->join('order_products as op', 'op.order_id', '=', 'o.id')
            ->join('channel_settings as cs', 'cs.channel_id', '=', 'o.channel_id')
            ->Join('shipment_info as si', 'si.order_id', '=', 'o.id')    
            ->leftJoin('rto_recommendations as rr', 'rr.order_id', '=', 'o.id')         
            ->Join('courier_settings as cos', 'si.courier_id', '=', 'cos.courier_id')
            ->leftJoin('couriers as c', 'c.id', '=', 'si.courier_id')
            ->leftJoin('order_courier_responses as ocr', 'ocr.order_id', '=', 'si.order_id');

        
        // Apply filters dynamically
        foreach ($queryFilters as $key => $value) {
            is_array($value) ? $orders->whereIn($key, $value) : $orders->where($key, $value);
        }
        $orders->whereNull('o.deleted_at');
        $orders->where('si.ndr_order_status',1);

        return $this->applyFilters($orders, $filters, $tab)
            ->groupBy('o.id')
            ->orderByDesc('o.channel_order_date');
    }

/**
 * Get order counts by status
 */
    private function getOrderCounts($companyId, $filters,$tab)
    {
        $counts = [
            "und" => 0, "rto" => 0, "del" => 0, "all" => 0
        ];        
        $undlistatuses = ShipmentStatus::where('parent_code', 'UND')
            ->where('status', '1')
            ->pluck('code')
            ->toArray();
        $all_statuses = array_merge($undlistatuses, ['RTO','RTOD','DEL']);
        // Count orders by shipment status
        $shipmentCounts = DB::table('orders as o')
            ->select('si.current_status', DB::raw('COUNT(DISTINCT o.id) as order_count'))
            ->join('order_products as op', 'op.order_id', '=', 'o.id')
            ->Join('shipment_info as si', 'si.order_id', '=', 'o.id')
            ->leftJoin('rto_recommendations as rr', 'rr.order_id', '=', 'o.id') 
            ->leftJoin('order_courier_responses as ocr', 'ocr.order_id', '=', 'si.order_id')           
            ->where('o.company_id', $companyId)
            ->whereIn('si.current_status', $all_statuses)
            ->whereNull('o.deleted_at')
            ->where('si.ndr_order_status',1);
            $shipmentCounts =  $this->applyFilters($shipmentCounts, $filters,$tab)
            ->groupBy('si.current_status')
            ->get();

        foreach ($shipmentCounts as $orderCount) {
            $counts['all'] += $orderCount->order_count;
            if($orderCount->current_status && in_array($orderCount->current_status,$undlistatuses)){
                $counts['und'] += $orderCount->order_count;
            }elseif($orderCount->current_status=='RTO' || $orderCount->current_status=='RTOD'){
                $counts['rto'] += $orderCount->order_count;
            }else{
                $counts[strtolower($orderCount->current_status)] = $orderCount->order_count;
            }
            
        }      

        return $counts;
    }
    public function reattempt(Request $request)
    {
        $validated = $request->validate([
            'order_id'    => 'required|exists:shipment_info,order_id',
            'ndr_reason'     => 'required|string',
            'action'         => 'required|in:reattempt,rto',
            'preferred_date' => 'required_if:action,reattempt|date|after:today',
            'address'        => 'nullable|string',
            'phone'          => 'nullable|digits:10',
            'remarks'        => 'nullable|string|max:255',
        ]);
        
        $undlistatuses = ShipmentStatus::where('parent_code', 'UND')
            ->where('status', '1')
            ->pluck('code')
            ->toArray();
        $shipment = ShipmentInfo::where('order_id', $validated['order_id'])->first();

        /**
         * ❌ Block invalid NDR actions
         */
        if (!in_array($shipment->current_status, $undlistatuses)) {
            return back()->withErrors([
                'error' => 'NDR action not allowed for this shipment.'
            ]);
        }

        /**
         * ❌ Max NDR attempts check (example: 3)
         */
        $attemptCount = NdrOrderHistory::where('order_id', $shipment->order_id)
            ->where('action', 'reattempt')
            ->count();

        if ($validated['action'] === 'reattempt' && $attemptCount >= 3) {
            return back()->withErrors([
                'error' => 'Maximum reattempt limit reached.'
            ]);
        }

        DB::transaction(function () use ($validated, $shipment) {

            /**
             * 1️⃣ Save NDR Request
             */
            $ndr = NdrOrderHistory::create([
                'company_id'    => $shipment->company_id,
                'order_id'      => $shipment->order_id,
                'ndr_reason'         => $validated['ndr_reason'],
                'action'         => $validated['action'],
                'preferred_delivery_date' => $validated['preferred_date'] ?? null,
                'address'        => $validated['address'] ?? null,
                'landmark'       => $validated['landmark'] ?? null,
                'phone'          => $validated['phone'] ?? null,
                'remarks'        => $validated['remarks'] ?? null,
                'ndr_status'         => 'pending',
            ]);

            /**
             * 2️⃣ Update Shipment Status
             */
            if ($validated['action'] === 'reattempt') {
                $shipment->update([
                    'status' => 'REATTEMPT_REQUESTED'
                ]);
            } else {
                $shipment->update([
                    'status' => 'RTO_REQUESTED'
                ]);
            }

            
        });

        return redirect()->back()->with('success', 'NDR request submitted successfully.');
    }
    
}
