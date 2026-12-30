@php $currency = \App\Services\InstitutionProfile::currency(Auth::user()?->school); @endphp
<x-app-layout title="Transport Setup">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-[#14243B] mb-0">Transport Setup</h2>
                <p class="text-sm text-[#667085] mb-0">Register drivers, vehicles, routes, and stops. License and insurance dates are informational only.</p>
            </div>
            <a href="{{ route('transport.allocations.index') }}" class="btn btn-outline-primary btn-sm">Student Allocations</a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5 space-y-4">
                <h3 class="text-base font-bold text-[#14243B] mb-0">Register Driver</h3>
                <form method="POST" action="{{ route('transport.setup.drivers') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <div><label for="driver-name" class="form-label small fw-semibold">Full name *</label><input id="driver-name" name="full_name" value="{{ old('full_name') }}" maxlength="120" required class="form-control form-control-sm"></div>
                    <div><label for="driver-phone" class="form-label small fw-semibold">Phone</label><input id="driver-phone" name="phone" value="{{ old('phone') }}" maxlength="30" class="form-control form-control-sm"></div>
                    <div><label for="license-no" class="form-label small fw-semibold">License number</label><input id="license-no" name="license_no" value="{{ old('license_no') }}" maxlength="50" class="form-control form-control-sm"></div>
                    <div><label for="license-expiry" class="form-label small fw-semibold">License expiry</label><input id="license-expiry" type="date" name="license_expiry" value="{{ old('license_expiry') }}" class="form-control form-control-sm"></div>
                    <div class="sm:col-span-2 text-end"><button class="btn btn-primary btn-sm" type="submit">Register Driver</button></div>
                </form>
                <ul class="list-group list-group-flush small">
                    @forelse($drivers as $driver)<li class="list-group-item px-0">{{ $driver->full_name }} · <span class="badge bg-{{ $driver->status === 'active' ? 'success' : 'secondary' }}">{{ $driver->status }}</span> · License: {{ $driver->license_expiry?->toDateString() ?? 'N/A' }}</li>@empty<li class="list-group-item px-0 text-muted">No drivers registered.</li>@endforelse
                </ul>
            </section>

            <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5 space-y-4">
                <h3 class="text-base font-bold text-[#14243B] mb-0">Register Vehicle</h3>
                <form method="POST" action="{{ route('transport.setup.vehicles') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <div><label for="vehicle-reg" class="form-label small fw-semibold">Registration # *</label><input id="vehicle-reg" name="registration_no" value="{{ old('registration_no') }}" maxlength="30" required class="form-control form-control-sm"></div>
                    <div><label for="vehicle-model" class="form-label small fw-semibold">Model</label><input id="vehicle-model" name="model" value="{{ old('model') }}" maxlength="100" class="form-control form-control-sm"></div>
                    <div><label for="capacity" class="form-label small fw-semibold">Capacity *</label><input id="capacity" name="capacity" value="{{ old('capacity') }}" type="number" min="1" max="1000" required class="form-control form-control-sm"></div>
                    <div><label for="vehicle-driver" class="form-label small fw-semibold">Driver</label><select id="vehicle-driver" name="driver_id" class="form-select form-select-sm"><option value="">Not assigned</option>@foreach($drivers->where('status','active') as $driver)<option value="{{ $driver->id }}">{{ $driver->full_name }}</option>@endforeach</select></div>
                    <div><label for="insurance-expiry" class="form-label small fw-semibold">Insurance expiry</label><input id="insurance-expiry" name="insurance_expiry" value="{{ old('insurance_expiry') }}" type="date" class="form-control form-control-sm"></div>
                    <div class="self-end text-end"><button class="btn btn-primary btn-sm" type="submit">Register Vehicle</button></div>
                </form>
                <ul class="list-group list-group-flush small">
                    @forelse($vehicles as $vehicle)<li class="list-group-item px-0">{{ $vehicle->registration_no }} ({{ $vehicle->capacity }} seats) · <span class="badge bg-{{ $vehicle->status === 'active' ? 'success' : 'secondary' }}">{{ $vehicle->status }}</span></li>@empty<li class="list-group-item px-0 text-muted">No vehicles registered.</li>@endforelse
                </ul>
            </section>
        </div>

        <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5 space-y-4">
            <h3 class="text-base font-bold text-[#14243B] mb-0">Create Route</h3>
            <form method="POST" action="{{ route('transport.setup.routes') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @csrf
                <div><label for="route-name" class="form-label small fw-semibold">Route name *</label><input id="route-name" name="route_name" value="{{ old('route_name') }}" maxlength="100" required class="form-control form-control-sm"></div>
                <div><label for="start-point" class="form-label small fw-semibold">Start point</label><input id="start-point" name="start_point" value="{{ old('start_point') }}" maxlength="120" class="form-control form-control-sm"></div>
                <div><label for="end-point" class="form-label small fw-semibold">End point</label><input id="end-point" name="end_point" value="{{ old('end_point') }}" maxlength="120" class="form-control form-control-sm"></div>
                <div><label for="new-route-vehicle" class="form-label small fw-semibold">Vehicle</label><select id="new-route-vehicle" name="vehicle_id" class="form-select form-select-sm"><option value="">Not assigned</option>@foreach($vehicles->where('status','active') as $vehicle)<option value="{{ $vehicle->id }}">{{ $vehicle->registration_no }}</option>@endforeach</select></div>
                <div><label for="new-route-driver" class="form-label small fw-semibold">Driver</label><select id="new-route-driver" name="driver_id" class="form-select form-select-sm"><option value="">Not assigned</option>@foreach($drivers->where('status','active') as $driver)<option value="{{ $driver->id }}">{{ $driver->full_name }}</option>@endforeach</select></div>
                <div><label for="fee-amount" class="form-label small fw-semibold">Route fee ({{ $currency }}, informational) *</label><input id="fee-amount" name="fee_amount" value="{{ old('fee_amount', '0') }}" type="number" min="0" step="0.01" required class="form-control form-control-sm"></div>
                <div class="md:col-span-3 text-end"><button class="btn btn-primary btn-sm" type="submit">Create Route</button></div>
            </form>
        </section>

        @forelse($routes as $route)
            <section class="bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-5 space-y-3">
                <div class="flex flex-wrap justify-between items-center gap-2">
                    <h3 class="text-base font-bold text-[#14243B] mb-0">{{ $route->route_name }}</h3>
                    <span class="small text-muted">Vehicle: {{ $route->vehicle?->registration_no ?? 'Unassigned' }} · Driver: {{ $route->driver?->full_name ?? 'Unassigned' }} · Fee: {{ $currency }} {{ number_format($route->fee_amount, 2) }}</span>
                </div>
                <form method="POST" action="{{ route('transport.setup.assignment', $route->id) }}" class="flex flex-wrap gap-2 items-end">
                    @csrf
                    <div><label for="route-vehicle-{{ $route->id }}" class="form-label small mb-1">Assign vehicle</label><select id="route-vehicle-{{ $route->id }}" name="vehicle_id" required class="form-select form-select-sm"><option value="">Choose vehicle</option>@foreach($vehicles->where('status','active') as $vehicle)<option value="{{ $vehicle->id }}" @selected($route->vehicle_id === $vehicle->id)>{{ $vehicle->registration_no }}</option>@endforeach</select></div>
                    <div><label for="route-driver-{{ $route->id }}" class="form-label small mb-1">Driver</label><select id="route-driver-{{ $route->id }}" name="driver_id" class="form-select form-select-sm"><option value="">Unassigned</option>@foreach($drivers->where('status','active') as $driver)<option value="{{ $driver->id }}" @selected($route->driver_id === $driver->id)>{{ $driver->full_name }}</option>@endforeach</select></div>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Save Assignment</button>
                </form>
                <div class="pt-2 border-t border-[#E5E8ED]">
                    <div class="small fw-semibold mb-2">Stops</div>
                    <ul class="list-group list-group-flush small mb-3">
                        @forelse($route->stops as $stop)<li class="list-group-item px-0">{{ $stop->sequence_no }}. {{ $stop->stop_name }} · {{ $stop->pickup_time ? substr((string) $stop->pickup_time, 0, 5) : 'Time not provided' }}</li>@empty<li class="list-group-item px-0 text-muted">No stops added yet.</li>@endforelse
                    </ul>
                    <form method="POST" action="{{ route('transport.setup.stops', $route->id) }}" class="flex flex-wrap gap-2 items-end">
                        @csrf
                        <div><label for="stop-name-{{ $route->id }}" class="form-label small mb-1">Stop name</label><input id="stop-name-{{ $route->id }}" name="stop_name" maxlength="120" required class="form-control form-control-sm"></div>
                        <div><label for="stop-sequence-{{ $route->id }}" class="form-label small mb-1">Sequence</label><input id="stop-sequence-{{ $route->id }}" name="sequence_no" type="number" min="1" value="{{ ($route->stops->max('sequence_no') ?? 0) + 1 }}" required class="form-control form-control-sm" style="width:90px;"></div>
                        <div><label for="stop-time-{{ $route->id }}" class="form-label small mb-1">Pickup time</label><input id="stop-time-{{ $route->id }}" name="pickup_time" type="time" class="form-control form-control-sm"></div>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Add Stop</button>
                    </form>
                </div>
            </section>
        @empty
            <div class="bg-white rounded-xl border border-[#E5E8ED] p-5 text-muted small">No routes created yet.</div>
        @endforelse
    </div>
</x-app-layout>
