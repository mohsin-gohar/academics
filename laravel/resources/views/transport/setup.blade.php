<x-app-layout title="Transport Setup">
    <div class="p-3 space-y-4">
        <h2 class="text-xl font-bold">School Transport Setup</h2>
        <p>Register drivers, vehicles, routes and stops for this school. Enter actual records only. License/insurance dates are informational, not a regulatory compliance certification.</p>
        <a href="{{ route('transport.allocations.index') }}" class="btn btn-outline-primary">Student allocations</a>
        <section class="border rounded p-4"><h3 class="font-bold">Register driver</h3>
            <form method="POST" action="{{ route('transport.setup.drivers') }}" class="grid gap-2 md:grid-cols-2">
                @csrf
                <div><label for="driver-name">Full name</label><input id="driver-name" name="full_name" maxlength="120" required class="block border rounded p-2"></div>
                <div><label for="driver-phone">Phone</label><input id="driver-phone" name="phone" maxlength="30" class="block border rounded p-2"></div>
                <div><label for="license-no">License number</label><input id="license-no" name="license_no" maxlength="50" class="block border rounded p-2"></div>
                <div><label for="license-expiry">License expiry</label><input id="license-expiry" type="date" name="license_expiry" class="block border rounded p-2"></div>
                <button class="btn btn-primary" type="submit">Register driver</button>
            </form>
            <ul class="mt-3">@foreach($drivers as $driver)<li>{{ $driver->full_name }} · {{ $driver->status }} · License expiry {{ $driver->license_expiry?->toDateString() ?? 'Not provided' }}</li>@endforeach</ul>
        </section>
        <section class="border rounded p-4"><h3 class="font-bold">Register vehicle</h3>
            <form method="POST" action="{{ route('transport.setup.vehicles') }}" class="grid gap-2 md:grid-cols-2">
                @csrf
                <div><label for="vehicle-reg">Registration number</label><input id="vehicle-reg" name="registration_no" maxlength="30" required class="block border rounded p-2"></div>
                <div><label for="vehicle-model">Model</label><input id="vehicle-model" name="model" maxlength="100" class="block border rounded p-2"></div>
                <div><label for="capacity">Passenger capacity</label><input id="capacity" name="capacity" type="number" min="1" max="1000" required class="block border rounded p-2"></div>
                <div><label for="vehicle-driver">Driver</label><select id="vehicle-driver" name="driver_id" class="block border rounded p-2"><option value="">Not assigned</option>@foreach($drivers->where('status','active') as $driver)<option value="{{ $driver->id }}">{{ $driver->full_name }}</option>@endforeach</select></div>
                <div><label for="insurance-expiry">Insurance expiry</label><input id="insurance-expiry" name="insurance_expiry" type="date" class="block border rounded p-2"></div>
                <button class="btn btn-primary" type="submit">Register vehicle</button>
            </form>
            <ul class="mt-3">@foreach($vehicles as $vehicle)<li>{{ $vehicle->registration_no }} ({{ $vehicle->capacity }} seats) · {{ $vehicle->status }}</li>@endforeach</ul>
        </section>
        <section class="border rounded p-4"><h3 class="font-bold">Create route</h3>
            <form method="POST" action="{{ route('transport.setup.routes') }}" class="grid gap-2 md:grid-cols-2">
                @csrf
                <div><label for="route-name">Route name</label><input id="route-name" name="route_name" maxlength="100" required class="block border rounded p-2"></div>
                <div><label for="start-point">Start point</label><input id="start-point" name="start_point" maxlength="120" class="block border rounded p-2"></div>
                <div><label for="end-point">End point</label><input id="end-point" name="end_point" maxlength="120" class="block border rounded p-2"></div>
                <div><label for="new-route-vehicle">Vehicle</label><select id="new-route-vehicle" name="vehicle_id" class="block border rounded p-2"><option value="">Not assigned</option>@foreach($vehicles->where('status','active') as $vehicle)<option value="{{ $vehicle->id }}">{{ $vehicle->registration_no }}</option>@endforeach</select></div>
                <div><label for="new-route-driver">Driver</label><select id="new-route-driver" name="driver_id" class="block border rounded p-2"><option value="">Not assigned</option>@foreach($drivers->where('status','active') as $driver)<option value="{{ $driver->id }}">{{ $driver->full_name }}</option>@endforeach</select></div>
                <div><label for="fee-amount">Route fee (PKR, informational)</label><input id="fee-amount" name="fee_amount" type="number" min="0" step="0.01" required class="block border rounded p-2"></div>
                <button class="btn btn-primary" type="submit">Create route</button>
            </form>
        </section>
        @forelse($routes as $route)
            <section class="border rounded p-3">
                <h3 class="font-bold">{{ $route->route_name }}</h3>
                <p>Vehicle: {{ $route->vehicle?->registration_no ?? 'Unassigned' }} · Driver: {{ $route->driver?->full_name ?? 'Unassigned' }} · Fee: PKR {{ number_format($route->fee_amount, 2) }}</p>
                <form method="POST" action="{{ route('transport.setup.assignment', $route->id) }}" class="flex flex-wrap gap-2 my-2">
                    @csrf
                    <label for="route-vehicle-{{ $route->id }}">Assign vehicle</label><select id="route-vehicle-{{ $route->id }}" name="vehicle_id" required class="border p-1 rounded"><option value="">Choose vehicle</option>@foreach($vehicles->where('status','active') as $vehicle)<option value="{{ $vehicle->id }}" @selected($route->vehicle_id === $vehicle->id)>{{ $vehicle->registration_no }}</option>@endforeach</select>
                    <label for="route-driver-{{ $route->id }}">Driver</label><select id="route-driver-{{ $route->id }}" name="driver_id" class="border p-1 rounded"><option value="">Unassigned</option>@foreach($drivers->where('status','active') as $driver)<option value="{{ $driver->id }}" @selected($route->driver_id === $driver->id)>{{ $driver->full_name }}</option>@endforeach</select>
                    <button type="submit" class="btn btn-outline-primary">Save assignment</button>
                </form>
                <h4>Stops</h4><ul>@foreach($route->stops as $stop)<li>{{ $stop->sequence_no }}. {{ $stop->stop_name }} · {{ $stop->pickup_time?->format('H:i') ?? 'Time not provided' }}</li>@endforeach</ul>
                <form method="POST" action="{{ route('transport.setup.stops', $route->id) }}" class="flex flex-wrap gap-2 mt-3">
                    @csrf
                    <label for="stop-name-{{ $route->id }}">Stop name</label><input id="stop-name-{{ $route->id }}" name="stop_name" maxlength="120" required class="border rounded p-1">
                    <label for="stop-sequence-{{ $route->id }}">Sequence</label><input id="stop-sequence-{{ $route->id }}" name="sequence_no" type="number" min="1" value="{{ ($route->stops->max('sequence_no') ?? 0) + 1 }}" required class="border rounded p-1">
                    <label for="stop-time-{{ $route->id }}">Pickup time</label><input id="stop-time-{{ $route->id }}" name="pickup_time" type="time" class="border rounded p-1">
                    <button type="submit" class="btn btn-outline-primary">Add stop</button>
                </form>
            </section>
        @empty
            <p>No routes created yet.</p>
        @endforelse
    </div>
</x-app-layout>
