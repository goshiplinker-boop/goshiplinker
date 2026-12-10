@if($histories->isEmpty())

    <div class="text-center py-4">
        No history found.
    </div>

@else

    <div class="table-responsive">

        <table class="table table-bordered">

            <thead>

                <tr>
                    <th>Shipment Status</th>
                    <th>Status</th>
                    <th>Sent</th>
                    <th>Delivered</th>
                    <th>Read</th>
                </tr>

            </thead>

            <tbody>

                @foreach($histories as $history)
                    @php
                        $templateName = optional($history->template)->template_name;
                    @endphp

                    
                    <tr>
                        <td>
                        {{ ucwords($allStatuses[$templateName] ?? $templateName) }}
                        </td>
                        <td>
                            <span class="badge @if($history->status == 'sent') bg-soft-info text-info @elseif($history->status == 'delivered') bg-soft-success text-success @elseif($history->status == 'read') bg-soft-success text-success @else bg-soft-danger text-danger @endif">
                                {{ ucfirst($history->status) }}
                            </span>
                        </td>
                        <td>@if($history->sent_at) <i class="bi bi-check text-success fs-1"></i> @else -- @endif</td>                            
                        </td>   
                        <td>
                           @if($history->delivered_at) <i class="bi bi-check text-success fs-1"></i> @else -- @endif</td>
                        </td>
                        <td>
                            @if($history->read_at) <i class="bi bi-check text-success fs-1"></i> @else -- @endif</td>
                        </td>
                    </tr>

                @endforeach

            </tbody>

        </table>

    </div>

@endif