@props(['appointments', 'admin' => false, 'quickEdit' => false])
@php
    if ($quickEdit) {
        $statuses = array_combine(\App\Models\Appointment::STATUSES, array_map('ucfirst', \App\Models\Appointment::STATUSES));
        $payments = array_combine(\App\Models\Appointment::PAYMENTS, array_map('ucfirst', \App\Models\Appointment::PAYMENTS));
    }
@endphp
@if($appointments->isEmpty())
    <x-empty title="No appointments to display" icon="calendar3" />
@else
    <div class="table-responsive">
        <table @class(['table data-table align-middle mb-0', 'appointment-edit-table' => $quickEdit])>
            <thead><tr><th scope="col">Reference</th>@if($admin)<th scope="col">Customer</th>@endif<th scope="col">Pet &amp; services</th><th scope="col">Scheduled visit</th><th scope="col">Status</th><th scope="col">{{ $quickEdit ? 'Payment status' : 'Payment' }}</th>@if($quickEdit)<th scope="col">Payment method</th>@endif<th scope="col">Total</th>@if($quickEdit)<th scope="col">Actions</th>@endif</tr></thead>
            <tbody>
                @foreach($appointments as $appointment)
                    @php($formId = 'appointment-state-'.$appointment->id)
                    <tr>
                        <td><a class="fw-bold appointment-reference" href="{{ route($admin ? 'admin.appointments.show' : 'appointments.show', $appointment) }}">{{ $appointment->reference }}</a></td>
                        @if($admin)<td>{{ $appointment->user->name }}</td>@endif
                        <td><strong>{{ $appointment->pet->name }}</strong><small>{{ $appointment->serviceLines()->pluck('name')->join(', ') }}</small></td>
                        <td class="text-nowrap">{{ $appointment->appointment_date->format('j M Y') }}<small>{{ substr($appointment->start_time, 0, 5) }}–{{ substr($appointment->end_time, 0, 5) }}</small></td>
                        @if($quickEdit)
                            <td><x-appointment-state-select :form="$formId" name="status" :label="'Appointment status for '.$appointment->reference" :choices="$statuses" :value="$appointment->status" /></td>
                            <td><x-appointment-state-select :form="$formId" name="payment_status" :label="'Payment status for '.$appointment->reference" :choices="$payments" :value="$appointment->payment_status" /></td>
                            <td><x-appointment-state-select :form="$formId" name="payment_method" :label="'Payment method for '.$appointment->reference" :choices="$appointment->paymentMethodChoices()" :value="$appointment->payment_method" /></td>
                        @else
                            <td><x-status :value="$appointment->status" /></td>
                            <td><x-status :value="$appointment->payment_status" /></td>
                        @endif
                        <td class="text-nowrap">{{ \App\Support\Money::mmk($appointment->total_price) }}</td>
                        @if($quickEdit)
                            <td>
                                <form id="{{ $formId }}" action="{{ route('admin.appointments.state', $appointment) }}" method="post" data-quick-appointment>
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-outline-primary" type="submit" aria-label="Save {{ $appointment->reference }}">Save</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                    @if($quickEdit)
                        <tr class="appointment-row-feedback" hidden>
                            <td colspan="9"><p class="ajax-feedback mb-0" role="status" data-quick-message></p></td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
@endif
