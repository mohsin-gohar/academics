<x-app-layout title="School reports">
    <h2 class="text-2xl font-bold">School reports</h2>
    <p>Current records and selected-period operations are shown separately. Financial values use the original recorded amounts; no currency conversion or unrecorded payment is assumed.</p>
    <form method="GET" action="{{ route('school-admin.reports.index') }}" class="bg-white p-4 rounded-lg grid gap-2">
        <label for="date-from">From</label><input id="date-from" type="date" name="from" value="{{ $from }}" required class="form-control">
        <label for="date-to">To</label><input id="date-to" type="date" name="to" value="{{ $to }}" required class="form-control">
        <button class="btn btn-primary">Apply date range</button>
        <a class="btn btn-outline-primary" href="{{ route('school-admin.reports.export', ['from'=>$from,'to'=>$to]) }}">Download report CSV</a>
    </form>
    <div class="overflow-x-auto mt-4"><table class="table bg-white"><thead><tr><th>Scope</th><th>Metric</th><th>Value</th><th>Unit</th></tr></thead><tbody>@foreach($rows as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody></table></div>
</x-app-layout>
