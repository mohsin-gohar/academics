@props(['insights'])
<section class="acinsight mb-4" aria-label="{{ $insights['title'] }}" data-dashboard-insights>
    <div class="acinsight-header">
        <div>
            <span class="acinsight-kicker"><i class="fas fa-chart-simple" aria-hidden="true"></i> Workspace insights</span>
            <h2>{{ $insights['title'] }}</h2>
            <p>{{ $insights['description'] }}</p>
        </div>
        <span class="acinsight-date"><i class="fas fa-calendar-day" aria-hidden="true"></i> {{ now()->format('D, d M Y') }}</span>
    </div>
    <div class="acinsight-body">
        <div class="acinsight-metrics" data-count="{{ count($insights['metrics']) }}">
            @foreach($insights['metrics'] as $metric)
                <div class="acinsight-metric">
                    <span>{{ $metric['label'] }}</span>
                    <strong>{{ $metric['value'] }}</strong>
                    <small>{{ $metric['detail'] }}</small>
                </div>
            @endforeach
        </div>
        <div class="acinsight-content">
            <div class="acinsight-chart">
                <h3>{{ $insights['seriesTitle'] }}</h3>
                @php($maxValue = max(1, collect($insights['series'])->pluck('value')->filter(fn ($v) => $v !== null)->max() ?? 1))
                @forelse($insights['series'] as $item)
                    <div class="acinsight-chart-row">
                        <span class="acinsight-label">{{ $item['label'] }}</span>
                        @if($item['value'] !== null)
                            <progress class="acinsight-progress" value="{{ max(0, $item['value']) }}" max="{{ str_contains($item['display'], '%') ? 100 : $maxValue }}" aria-label="{{ $item['label'] }}: {{ $item['display'] }}">{{ $item['display'] }}</progress>
                        @else
                            <span class="acinsight-no-data" aria-hidden="true"></span>
                        @endif
                        <span class="acinsight-value">{{ $item['display'] }}</span>
                    </div>
                @empty
                    <p class="acinsight-empty">No matching records yet.</p>
                @endforelse
                @if($insights['seriesNote'] !== '')
                    <p class="acinsight-note">{{ $insights['seriesNote'] }}</p>
                @endif
            </div>
            <div class="acinsight-actions">
                <h3>Quick actions</h3>
                <p>Go directly to the work that needs your attention.</p>
                @foreach($insights['actions'] as $action)
                    <a href="{{ $action['url'] }}"><span>{{ $action['label'] }}</span><i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                @endforeach
            </div>
        </div>
    </div>
</section>
