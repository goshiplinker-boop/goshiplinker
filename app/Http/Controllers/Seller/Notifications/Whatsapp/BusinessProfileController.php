<?php

namespace App\Http\Controllers\Seller\Notifications\Whatsapp;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\AiSensy\BusinessProfileService;
use App\Models\CompanyWhatsappAccount;
class BusinessProfileController extends Controller
{
    public function index(Request $request)
    {
        $company_id = session('company_id');
        $limit = $request->input('limit', default_pagination_limit());

        $seg = request()->segment(1);

        if ($seg == 'admin') {
            $CompanyWhatsappAccount = CompanyWhatsappAccount::where('company_id', $company_id)
                ->paginate($limit);
        } else {
            $CompanyWhatsappAccount = CompanyWhatsappAccount::paginate($limit);
        }

        return view(
            'seller.notifications.whatsapp.business_profiles',
            compact('CompanyWhatsappAccount')
        );
    }   

    public function create()
    {
        return view(
            'seller.notifications.whatsapp.create_business_profile'
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'display_name' => 'required|string|max:255',

            'email' => 'required|email|max:255',

            'business_name' => 'required|string|max:255',

            'contact' => 'required|digits:10',
        ]);

        $timezone = 'Asia/Calcutta GMT+05:30';

        $company_size = '1-10';

        $password = \Str::password(16);

        $payload = [
            'display_name' => $request->display_name,

            'email' => $request->email,

            'company' => $request->business_name,

            'contact' => $request->contact,

            'timezone' => $timezone,

            'currency' => 'INR',

            'companySize' => $company_size,

            'password' => $password,
        ];

        $service = new BusinessProfileService();

        $response = $service->create($payload);


        if (isset($response['id'])) {

            CompanyWhatsappAccount::updateOrCreate(

                [
                    'company_id' => session('company_id')
                ],

                [
                    'business_profile_id' => $response['id'],

                    'display_name' => $request->display_name,

                    'business_name' => $request->business_name,

                    'email' => $request->email,

                    'timezone' => $timezone,

                    'currency' => 'INR',

                    'company_size' => $company_size,

                    'phone_number' => $request->contact,

                    'password' => $password,

                    'status' => $response['data']['status'] ?? 'pending',
                ]
            );

            return redirect()
                ->route(panelPrefix() . '.business_profiles')
                ->with(
                    'success',
                    'Business profile created successfully'
                );
        }

        return back()
            ->withInput()
            ->with(
                'error',
                $response['message']
                ?? 'Unable to create business profile'
            );
    }
}
