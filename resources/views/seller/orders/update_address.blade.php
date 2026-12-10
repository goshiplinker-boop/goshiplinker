<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
        <title>Update Address</title>
         <link rel="icon" type="image/png" sizes="512x512" href="{{ asset(env('PUBLIC_ASSETS') . '/images/favicon.png')}}" />
         <link rel="apple-touch-icon" sizes="512x512" href="{{ asset(env('PUBLIC_ASSETS') . '/images/favicon.png')}}" />
        <link rel="stylesheet" href="{{ asset(env('PUBLIC_ASSETS') . '/vendor/bootstrap-icons/font/bootstrap-icons.css') }}">
        <link rel="preload" href="{{ asset(env('PUBLIC_ASSETS') . '/css/theme.min.css') }}" data-hs-appearance="default" as="style">
        <script>
            window.hs_config = {
                "themeAppearance": {
                    "layoutSkin": "default"
                }
            };
        </script>
        <style>
            /* Custom Styling */
            {{$manageTrackingPage->custom_style_script }}
        </style>
    </head>
   <body id="{{$manageTrackingPage->company_id }}">
      <main id="content" role="main" class="main">        
         @if(isset($jsonData['announcement']))
         <a href="{{$jsonData['announcement_url']??''}}">
            <div class="alert alert-primary text-center" style="background-color:{{ $jsonData['theme_color']??'' }};" role="alert">{{$jsonData['announcement']}}</div>
         </a>
         @endif
         <div class="container pt-3">
            <div class="d-flex justify-content-center">
                <a href="{{ $jsonData['website_url'] }}">
                    <img src="{{!empty($jsonData['website_logo'])? asset(env('PUBLIC_ASSETS').'/images/tracking/logos/' . basename($jsonData['website_logo'])) : asset(env('PUBLIC_ASSETS') . '/svg/logos/logo.svg') }}"  alt="Image Description" style="width: 10rem;">
                </a>
            </div>
            <hr>
            @if(session('success'))
            <div class="alert alert-soft-success alert-dismissible" role="alert">
                  {!! session('success') !!}
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>         
         @endif
         @if(session('error'))
            <div class="alert alert-soft-danger alert-dismissible" role="alert">
                  {!! session('error') !!}
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>               
         @endif
         @if($order && !session()->has('success'))
            <div class="content container-fluid p-0 mb-7">
               <div class="row justify-content-lg-center">
                  <div class="col-lg-10">
                     <div class="row">                        
                        <div class="col-lg-6 m-auto">
                           <div class="card mb-3 mb-lg-5">
                              <div class="card-header card-header-content-between">
                                 <h4 class="card-header-title">Order Number: {{$order->vendor_order_number??''}}</h4>

                                 <span >{{$order->s_fullname}}</span>
                              </div>
                              
                              <div class="card-body" >
                                 <div class="row">    
                                    <form method="POST" class="needs-validation" action="{{ route('save_updated_address', [$website_domain, $order->id]) }}" novalidate>

                                    @csrf

                                    <div class="mb-3">
                                       <label>Address</label>
                                       <textarea name="address" class="form-control" required>{{ old('address', $order->s_complete_address) }}</textarea>
                                       @error('address')
                                          <span class="text-danger">{{ $message }}</span>
                                       @enderror
                                       <span class="invalid-feedback">PLease enter address</span>
                                    </div>
                                    <div class="mb-3">
                                       <label>Pincode</label>
                                       <input type="text" required name="pincode" class="form-control" value="{{ old('pincode', $order->s_zipcode) }}">
                                       @error('pincode')
                                          <span class="text-danger">{{ $message }}</span>
                                       @enderror
                                       <span class="invalid-feedback">Invalid Pincode</span>
                                    </div>
                                    <div class="mb-3">
                                       <label>City</label>
                                       <input type="text" name="city" class="form-control" required value="{{ old('city', $order->s_city) }}">
                                       @error('city')
                                          <span class="text-danger">{{ $message }}</span>
                                       @enderror
                                       <span class="invalid-feedback">PLease enter city</span>
                                    </div>

                                   <div class="mb-3">
                                       <label>State</label>

                                       <select name="state" class="form-select" required>

                                          <option value="">Select State</option>

                                          @foreach($states as $state)
                                             <option value="{{ $state->state_code }}"
                                                   {{ old('state', $order->s_state_code) == $state->state_code ? 'selected' : '' }}>
                                                   {{ $state->name }}
                                             </option>
                                          @endforeach

                                       </select>
                                       @error('state')
                                          <span class="text-danger">{{ $message }}</span>
                                       @enderror
                                       <span class="invalid-feedback">Select state</span>
                                    </div>
                                    
                                     <div class="col-sm-12 text-end">
                                       <button type="submit" class="btn btn-primary btn-sm"> Update Address</button>
                                    </div>

                                 </form>
                                
                              </div>
                           </div>
                        </div>
                        
                     </div>
                  </div>                 
               </div>
            </div>
         @else
            @if(!session()->has('success'))
               <div class="alert alert-soft-danger alert-dismissible" role="alert">
                  Order does not exist
                     <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
               </div>   
            @endif 
         @endif
            <div class="row footer border-top border-bottom w-100 p-2">               
               <div class="col-md-10 mt-2">            
                     @if(isset($jsonData['support_email_address']) || (isset($jsonData['support_contact_number'])))
                     <b>@if(isset($jsonData['support_email_address'])) Support Email: {{ $jsonData['support_email_address'] }} @endif @if(isset($jsonData['support_contact_number'])) | Support Phone: {{$jsonData['support_contact_number']}} @endif</b>
                     @endif
               </div>
                <div class="col-md-2">
                    Powered By
                    <a href="https://parcelmind.com/"><img class="navbar-brand-logo" src="{{ asset(env('PUBLIC_ASSETS') . '/images/logo/PM_Logo.png') }}" alt="Logo" data-hs-theme-appearance="default"></a>
                </div>
            </div>
         </div>
      </main>
      <script src="{{ asset(env('PUBLIC_ASSETS') . '/js/theme.min.js') }}"></script>
      <script src="{{ asset(env('PUBLIC_ASSETS') . '/js/hs.theme-appearance.js') }}"></script>
   </body>
</html>