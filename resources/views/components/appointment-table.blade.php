@props(['appointments', 'admin' => false])
@if($appointments->isEmpty())
    <x-empty title="No appointments to display" icon="calendar3" />
@else
    <div class="table-responsive">
        <table class="table data-table align-middle mb-0">
            <thead><tr><th scope="col">Reference</th>@if($admin)<th scope="col">Customer</th>@endif<th scope="col">Pet &amp; services</th><th scope="col">Scheduled visit</th><th scope="col">Status</th><th scope="col">Payment</th><th scope="col">Total</th></tr></thead>
            <tbody>
                @foreach($appointments as $appointment)
                    <tr>
                        <td><a class="fw-bold appointment-reference" href="{{ route($admin ? 'admin.appointments.show' : 'appointments.show', $appointment) }}">{{ $appointment->reference }}</a></td>
                        @if($admin)<td>{{ $appointment->user->name }}</td>@endif
                        <td><strong>{{ $appointment->pet->name }}</strong><small>{{ $appointment->serviceLines()->pluck('name')->join(', ') }}</small></td>
                        <td class="text-nowrap">{{ $appointment->appointment_date->format('j M Y') }}<small>{{ substr($appointment->start_time, 0, 5) }}–{{ substr($appointment->end_time, 0, 5) }}</small></td>
                            <td><x-status :value="$appointment->status" /></td>
                            <td><x-status :value="$appointment->payment_status" /></td>
                        <td class="text-nowrap">{{ \App\Support\Money::mmk($appointment->total_price) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
