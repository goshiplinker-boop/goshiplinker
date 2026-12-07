<?php

namespace App\Http\Controllers\Seller\Notifications\Whatsapp;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\WhatsappNotification;
use App\Models\WhatsappTemplate;
use App\Models\ShipmentStatus;
use App\Services\WhatsappService;
use Illuminate\Support\Facades\Http;
use App\Models\ChannelSetting;
use App\Models\Company;
use App\Helpers\WhatsappHelper;
use App\Models\CompanyWhatsappAccount;
class WhatsappTemplateController extends Controller
{
    
   public function index()
    {
        $companyId = session('company_id');
        $segment = request()->segment(1);
        $templates = WhatsappTemplate::with('whatsapp_pricing');
        if($segment == 'admin') {
            $templates->where('company_id', $companyId); 
        } else {
            $templates->whereNull('company_id');               
        }
        $templates = $templates->get();
        $order_statuses = [
            'N'   => 'Place Order',
            'P'   => 'Ready To Ship',
            'COC' => 'COD Order Confirmation',
            'S'   => 'Shipped',
            'WAC' => 'Address Confirmation',
            'WACT' => 'Thank you for address confirmation'
        ];

        $shiment_statuses = ShipmentStatus::where('status', 1)
            ->pluck('name', 'code');

        return view(
            'seller.notifications.whatsapp.whatsapp_list',
            compact('templates', 'shiment_statuses', 'order_statuses')
        );
    }
    public function create()
    {
        $order_statuses = [
            "COC"=>"COD Order Confirmation",
            "WAC"=>"Address Confirmation",
            "WACT" => "Thank you for address confirmation",
            "N"=>"Place Order",
            "P"=>"Ready To Ship",
            "S"=>"Shipped",
            "INT"=>"Intransit",
            "OFD"=>"Out For Delivery",
            "DEL" => "Delivered"
        ];
        $companies = CompanyWhatsappAccount::all();
        return view(
            'seller.notifications.whatsapp.create_template',compact('order_statuses','companies')
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'template_name' => 'required|string',
            'template_code' => 'required|string|max:100',
            'category' => 'required|in:MARKETING,UTILITY,AUTHENTICATION',
            'language' => 'required|string|max:10',

            'header_type' => 'nullable|in:TEXT,IMAGE,VIDEO,FILE,LOCATION',

            'header_text' => 'nullable|string|max:60',

            'body' => 'required|string|max:1024',

            'footer_text' => 'nullable|string|max:60',

            'buttons' => 'nullable|array',
            'variables' => 'required|string',
        ]);

        $company_id = $request->company_id?:null;
        if(!empty($company_id)){
            $whatsapp_account_token = CompanyWhatsappAccount::where('company_id',$company_id)->first();
            $token = $whatsapp_account_token->token??'';
        }else{
            $token = env('WHATSAPP_TOKEN');
        }
        $variables = explode(',',$request->variables);
        
       
        try {

            $components = [];

            /*
            |--------------------------------------------------------------------------
            | HEADER
            |--------------------------------------------------------------------------
            */

            if (
                $request->header_type == 'TEXT'
                && !empty($request->header_text)
            ) {

                $components[] = [
                    "type" => "HEADER",
                    "format" => "TEXT",
                    "text" => $request->header_text
                ];
            }

            if (
                in_array(
                    $request->header_type,
                    ['IMAGE', 'VIDEO', 'FILE','LOCATION']
                )
                && !empty($request->media_url)
            ) {

                $components[] = [
                    "type" => "HEADER",
                    "format" => $request->header_type,
                    "example" => [
                        "header_handle" => [
                            $request->media_url
                        ]
                    ]
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | BODY
            |--------------------------------------------------------------------------
            */

            $bodyComponent = [
                "type" => "BODY",
                "text" => $request->body
            ];

            preg_match_all('/{{(.*?)}}/', $request->body, $matches);
            
           
            $temdata['customer_name'] = 'John Doe';
            $temdata['tracking_id'] = '7X110073249';
            $temdata['tracking_url'] = 'https://app.parcelmind.com/shipping/track/pm/7X110073249';
            $temdata['order_id'] = 123;
            $temdata['payment_method'] = 'Cash On Delivery';
            $temdata['amount'] = 50;
            $temdata['store'] = "Parcelmind";
            $temdata['product_name'] = "Tshirt";
            $temdata['expected_delivery_date'] = 'Expected delivery: ' . \Carbon\Carbon::now()->addDays(2)->format('F j, Y');
            $temdata['regards'] = "Parcelmind";
            $temdata['shipping_address'] = "New Delhi, India";
        
           
            if (!empty($matches[0])) {
                

                $examples = [];

                foreach ($matches[0] as $k=> $variable) {
                    $variable_key = $variables[$k]??'';
                    $variable_text = $temdata[$variable_key]??'test';                    
                    $examples[] = $variable_text;
                }

                $bodyComponent['example'] = [
                    'body_text' => [
                        $examples
                    ]
                ];
            }
            $components[] = $bodyComponent;

            /*
            |--------------------------------------------------------------------------
            | FOOTER
            |--------------------------------------------------------------------------
            */

            if (!empty($request->footer_text)) {

                $components[] = [
                    "type" => "FOOTER",
                    "text" => $request->footer_text
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | BUTTONS
            |--------------------------------------------------------------------------
            */

            if (!empty($request->buttons)) {

                $buttonArray = [];

                foreach ($request->buttons as $button) {

                    if (
                        !empty($button['text'])
                        && !empty($button['type'])
                    ) {

                        if ($button['type'] == 'PHONE_NUMBER') {

                            $buttonArray[] = [
                                "type" => "PHONE_NUMBER",
                                "text" => $button['text'],
                                "phone_number" => $button['value']
                            ];
                        }

                        elseif ($button['type'] == 'URL') {
                            $buturl = preg_replace('/\{\{\d+\}\}/', 'pm/7X110073249', $button['value']);
                            $buttonArray[] = [
                                "type" => "URL",
                                "text" => $button['text'],
                                "url" => $button['value'],
                                "example"=> [
                                    $buturl
                                ]
                            ];
                        }

                        else {

                            $buttonArray[] = [
                                "type" => "QUICK_REPLY",
                                "text" => $button['text']
                            ];
                        }
                    }
                }

                if (!empty($buttonArray)) {

                    $components[] = [
                        "type" => "BUTTONS",
                        "buttons" => $buttonArray
                    ];
                }
            }

            /*
            |--------------------------------------------------------------------------
            | PAYLOAD
            |--------------------------------------------------------------------------
            */

            $payload = [
                "name" => strtolower($request->template_code),
                "language" => $request->language,
                "category" => strtoupper($request->category),
                "components" => $components
            ];

            \Log::info(
                'WhatsApp Template Payload',
                $payload
            );

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'Authorization' => 'Bearer '.$token,
            ])->post(
                env('WHATSAPP_API_URL').'/wa_template',
                $payload
            );

            $result = $response->json();

            \Log::info(
                'WhatsApp Template Response',
                $result ?? []
            );
            $header_text = $request->header_text??'';
            if( in_array( $request->header_type, ['IMAGE', 'VIDEO', 'FILE','LOCATION'] ) && !empty($request->media_url)){
                $header_text = $request->media_url;
            }

            if ($response->successful()) {

                WhatsappTemplate::create([
                    'company_id' => $request->company_id?:null,
                    'template_id' => $result['id'],
                    'template_name' => $request->template_name,
                    'template_code' => $request->template_code,
                    'category' => strtolower($request->category),
                    'language_code' => $request->language,
                    'header_type' => $request->header_type,
                    'header_text' => $header_text,
                    'body' => $request->body,
                    'footer_text' => $request->footer_text,
                    'buttons' => !empty($request->buttons)
                        ? $request->buttons
                        : null,
                    'variables' => $variables
                        ? $variables
                        : null,
                    'provider' => 'aisensy',
                    'provider_status' => 'pending'
                ]);

                return redirect()
                    ->route(panelPrefix().'.whatsapp_list')
                    ->with(
                        'success',
                        'Template created successfully'
                    );
            }

            return back()->withInput()->with(
                'error',
                $result['message'].','.$result['error_user_msg']??'Unable to create template'
            );

        } catch (\Exception $e) {

            \Log::error(
                'Template Create Error',
                [
                    'message' => $e->getMessage()
                ]
            );

            return back()->withInput()->with(
                'error',
                $e->getMessage()
            );
        }
    }

    public function updateTemplateStatus(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:whatsapp_templates,id',
            'status' => 'required|in:0,1'
        ]);

        $companyId = session('company_id');
        $segment = request()->segment(1);
        if ($segment != 'admin') {
            $companyId = null;
        }
        $template = WhatsappTemplate::where('company_id', $companyId)
        ->where('id', $request->id)
        ->firstOrFail();

        $template->update([
            'status' => $request->status
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status updated successfully'
        ]);
    }
    
}