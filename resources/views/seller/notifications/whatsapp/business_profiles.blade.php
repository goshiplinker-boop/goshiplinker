<x-layout>
   <x-slot name="title">Whatsapp Business Profiles</x-slot>
   <x-slot name="breadcrumbs">Whatsapp Business Profiles</x-slot>
   <x-slot name="page_header_title">
      <h1 class="page-header-title">Whatsapp Business Profiles</h1>
   </x-slot>
   <x-slot name="headerbuttons">
        <div class="col-sm-auto">
            <a href="javascript:history.back()" class="btn btn-light btn-sm"><i class="bi bi-chevron-left"></i> {{__('message.back')}}</a>
            @if($CompanyWhatsappAccount->isEmpty())
             <a class="btn btn-primary btn-sm" href="{{ route('business_profile_create') }}"><i class="bi bi-plus-circle me-1"></i>Create</a>
            @endif
        </div>
   </x-slot>
   <x-slot name="main">
      @if(session('success'))
      <div class="alert alert-soft-success" role="alert">
         {{ session('success') }}
      </div>
      @endif
      <div class="card">
         @if($CompanyWhatsappAccount->isEmpty())
         <p class="text-center my-2">No business profiles found.</p>
         @else
         <div class="card-header">
            <h4 class="card-header-title">All Business Profiles </h4>
         </div>
         <div class="table-responsive datatable-custom">
            <table id="datatable" class="table table-lg table-borderless table-thead-bordered table-align-middle card-table" data-hs-datatables-options='{
               "columnDefs": [{
               "targets": [0, 7],
               "orderable": false
               }],
               "order": [],
               "info": {
               "totalQty": "#datatableWithPaginationInfoTotalQty"
               },
               "search": "#datatableSearch",
               "entries": "#datatableEntries",
               "pageLength": 15,
               "isResponsive": false,
               "isShowPaging": false,
               "pagination": "datatablePagination"
               }'>
               <thead class="thead-light">
                  <tr>
                     <th>Business Profile Id</th>             
                     <th>Name</th>
                     <th>Email</th> 
                     <th>Contact</th>
                     <th>Company</th>                                         
                     <th>Status</th>
                     <th>Created At</th>
                  </tr>
               </thead>
               <tbody>
                    @foreach($CompanyWhatsappAccount as $CompanyWhats)
                        <tr>
                            <td>{{$CompanyWhats->business_profile_id}}</td>
                            <td>{{$CompanyWhats->display_name}}</td>
                            <td>{{$CompanyWhats->email}}</td>
                            <td>{{$CompanyWhats->phone_number}}</td>
                            <td>{{$CompanyWhats->business_name}}</td>
                            <td>{{$CompanyWhats->status}}</td>
                            <td>{{$CompanyWhats->created_at}}</td>
                        </tr>
                    @endforeach
               </tbody>
            </table>
            @endif
         </div>
         <div class="card-footer">
            {{ $CompanyWhatsappAccount->links('pagination::bootstrap-5') }}
         </div>
      </div>
   </x-slot>
</x-layout>