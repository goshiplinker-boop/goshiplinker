<?php

namespace App\Http\Controllers\Seller\Notifications\Whatsapp;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\WhatsappNotification;
use App\Models\WhatsappTemplate;
use App\Models\ShipmentStatus;
use App\Services\WhatsappService;
use App\Models\ChannelSetting;
use App\Helpers\WhatsappHelper;
use App\Models\ManageTrackingPage;
use App\Models\Order;
class WhatsappNotificationController extends Controller
{
    
    public function notifications(Request $request)
    {
        $companyId = session('company_id');
        $limit = $request->input('limit', default_pagination_limit()); 
        if ($limit <= 0 || $limit > 500) {
            $limit = default_pagination_limit();
        }
        // Latest notification ID for each order
        $latestNotifications = WhatsappNotification::query()
            ->selectRaw('MAX(id) as id')
            ->where('company_id', $companyId)
            ->groupBy('order_id');

        // Total notifications per order
        $notificationCounts = WhatsappNotification::query()
            ->selectRaw('order_id, COUNT(*) as notification_count')
            ->where('company_id', $companyId)
            ->groupBy('order_id');

        $query = WhatsappNotification::query()
            ->joinSub($latestNotifications, 'latest', function ($join) {
                $join->on('whatsapp_notifications.id', '=', 'latest.id');
            })
            ->join('orders', 'orders.id', '=', 'whatsapp_notifications.order_id')
            ->joinSub($notificationCounts, 'counts', function ($join) {
                $join->on('counts.order_id', '=', 'whatsapp_notifications.order_id');
            })
            ->select(
                'whatsapp_notifications.*',
                'orders.vendor_order_number',
                'counts.notification_count'
            );

        if ($request->filled('status')) {
            $query->where('whatsapp_notifications.status', $request->status);
        }

        if ($request->filled('mobile')) {
            $query->where(
                'whatsapp_notifications.mobile',
                'LIKE',
                '%' . $request->mobile . '%'
            );
        }

        if ($request->filled('vendor_order_number')) {
            $query->where(
                'orders.vendor_order_number',
                $request->vendor_order_number
            );
        }

        $notifications = $query
            ->orderByDesc('whatsapp_notifications.id')
            ->paginate($limit);
        return view(
            'seller.notifications.whatsapp.index',
            compact('notifications')
        );
    }

    public function show($id)
    {
        $notification = WhatsappNotification::with('template')
            ->findOrFail($id);

        return view('seller.notifications.whatsapp.show', compact('notification'));
    }
    
    public function history($orderId)
    {
        $companyId = session('company_id');

        $histories = WhatsappNotification::with('template')->where('company_id',$companyId)->where('order_id', $orderId)->latest() ->get();
        
        $shiment_statuses = ShipmentStatus::where('status', 1)->pluck('name', 'code')->toArray();

        $order_statuses = [
            "COC"=>"COD Order Confirmation",
            "WAC"=>"Address Confirmation",
            "WACT" => "Thank you for address confirmation",
            "N"=>"Place Order",
            "P"=>"Ready To Ship",
            "S"=>"Shipped",            
        ];
        $allStatuses = array_merge($order_statuses, $shiment_statuses);
        return view(
            'seller.notifications.whatsapp.history',
            compact('histories', 'allStatuses')
        );
    }
    
    public function history_details(Request $request, $orderId)
    {
        $companyId = session('company_id');
        $limit = $request->input('limit', default_pagination_limit()); 
        if ($limit <= 0 || $limit > 500) {
            $limit = default_pagination_limit();
        }
        $query = WhatsappNotification::with(['order', 'template'])
            ->where('company_id', $companyId)
            ->where('order_id', $orderId);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('mobile')) {
            $query->where('mobile', 'LIKE', '%' . $request->mobile . '%');
        }

        if ($request->filled('vendor_order_number')) {
            $query->whereHas('order', function ($q) use ($request) {
                $q->where(
                    'vendor_order_number',
                    $request->vendor_order_number
                );
            });
        }

        $histories = $query
            ->orderByDesc('id')
            ->paginate($limit);
        
        $shiment_statuses = ShipmentStatus::where('status', 1)->pluck('name', 'code')->toArray();

        $order_statuses = [
            "COC"=>"COD Order Confirmation",
            "WAC"=>"Address Confirmation",
            "WACT" => "Thank you for address confirmation",
            "N"=>"Place Order",
            "P"=>"Ready To Ship",
            "S"=>"Shipped",            
        ];
        $allStatuses = array_merge($order_statuses, $shiment_statuses);
        return view(
            'seller.notifications.whatsapp.notification_details',
            compact('histories', 'allStatuses')
        );
    }
    public function sendTestMessage(Request $request)
    {
        $request->validate([
            'mobile' => 'required|digits:10',
            'status_code' => 'required|string|max:1000',
        ]);

        $company_id = 0;
        $segment = request()->segment(1);

        $mobile = $request->mobile;
        $current_status_code = $request->status_code;

        if ($segment == 'admin') {

            $company_id = session('company_id');

            $template = WhatsappTemplate::where('company_id', $company_id)
                ->where('template_name', $current_status_code)
                ->where('provider_status', 'approved')
                ->first();

        } else {

            $template = WhatsappTemplate::whereNull('company_id')
                ->where('template_name', $current_status_code)
                ->where('provider_status', 'approved')
                ->first();
        }

        if (!$template) {

            return back()->with(
                'error',
                'Template does not exist'
            );
        }

        $tempbuttons = $template->buttons ?? [];

        $channel = ChannelSetting::where('company_id', $company_id)
            ->select('brand_name')
            ->first();

        $productName = "Test product";
        $order_id = rand(1000, 9999);

        $store = $channel->brand_name ?? 'Parcelmind';

        $temdata = [
            'customer_name' => 'John Doe',
            'tracking_id' => '123',
            'tracking_url' => 'https://app.parcelmind.com/shipping/track/pm/7X110073249',
            'order_id' => $order_id,
            'payment_method' => 'Cash On Delivery',
            'amount' => '50',
            'store' => $store,
            'product_name' => $productName,
            'shipping_address' => 'Sector 49 sohana road gurgaon 122018',
            'expected_delivery_date' => 'Expected delivery: ' .
                \Carbon\Carbon::now()->addDays(2)->format('F j, Y'),
            'regards' => $store,
        ];

        $parameters = $template->variables ?? [];

        $variables = [];

        foreach ($parameters as $param) {

            $variables[] = [
                'type' => 'text',
                'text' => (string)($temdata[$param] ?? '')
            ];
        }

        $components = [];

        // BODY COMPONENT
        if (!empty($variables)) {

            $components[] = [
                "type" => "body",
                "parameters" => $variables
            ];
        }

        // BUTTON COMPONENTS
        if (!empty($tempbuttons)) {

            $buttonIndex = 0;

            foreach ($tempbuttons as $tempbutton) {

                if (($tempbutton['type'] ?? '') == 'URL') {

                    $components[] = [
                        "type" => "button",
                        "sub_type" => "url",
                        "index" =>$buttonIndex,
                        "parameters" => [
                            [
                                "type" => "text",
                                "text" => "pm/7X110073249"
                            ]
                        ]
                    ];

                    
                }
                $buttonIndex++;
            }
        }

        //\Log::info($components);

        $response = app(WhatsappService::class)->send_whatsapp_test(
            $company_id,
            $mobile,
            $template->template_code,
            $order_id,
            $components
        );

        //\Log::info($response);

        if (!isset($response['error'])) {

            return back()->with(
                'success',
                'Test WhatsApp message sent successfully.'
            );
        }

        return back()->with(
            'error',
            $response['error'] ?? 'Unable to send WhatsApp message.'
        );
    }
    public function whatsapp_address_confirmation(Request $request)
    {
        $companyId = session('company_id');

        $order_ids = $request->order_ids ?? [];

        if ($order_ids && !is_array($order_ids)) {
            $order_ids = [$order_ids];
        }

        if (empty($order_ids) || !is_array($order_ids)) {
            session()->flash('error', 'Invalid or missing order IDs.');
            return;
        }

        $notificationdata = [
            'company_id' => $companyId,
            'current_status_code' => 'N',
            'old_current_status_code' => '',
            'shipment_id' => 0,
            'tracking_id' => '',
            'expected_delivery_date' => '',
        ];

        $whatsapp_template = WhatsappTemplate::where('template_name', 'WAC')
            ->where('language_code', 'en')
            ->where('category', 'utility')
            ->where('provider_status', 'approved')
            ->where('company_id', $companyId)
            ->first();

        $manageTracking = ManageTrackingPage::where("status", 1)->where("company_id", $companyId)->first();
        $domain = $manageTracking->website_domain??'pm';
        $notificationdata['domain'] = $domain;
        if (!$whatsapp_template) {
            session()->flash('error', 'WhatsApp template not found.');
            return;
        }

        $orders = Order::whereIn('id', $order_ids)
            ->where('company_id', $companyId)
            ->where('status_code', 'N')
            ->get();

        if ($orders->isEmpty()) {
            session()->flash('error', 'No valid orders found.');
            return;
        }

        foreach ($orders as $order) {
            $notificationdata['order_id'] = $order->id;            
            WhatsappHelper::shipmentDispatched(
                $order,
                $notificationdata,
                $whatsapp_template
            );
        }

        session()->flash('success', 'WhatsApp address confirmation sent successfully.');
    }
}