<x-app-layout title="Careers">
    <section class="ac-hero">
        <div class="ac-eyebrow"><i></i>Career centre</div>
        <h2>Campus <em>jobs</em></h2>
        <p>Applications go to the school's careers team. Deadlines end at midnight Pakistan time.</p>
        <nav><a href="#listings">Job board</a><a href="#editor">{{ $student ? 'Build my CV' : 'Create listing' }}</a></nav>
    </section>
    @if($student)
        <div class="ac-panels" id="editor">
            <form class="ac-panel ac-form" action="{{ route('campus.cv') }}" method="post">
                @csrf @method('PUT')
                <h2>CV builder</h2>
                <p>Your name and email come from your account. Only jobs you apply for receive a copy.</p>
                @foreach(['summary'=>600,'education'=>1200,'skills'=>800,'projects'=>1600] as $field=>$max)
                    <label>{{ ucfirst($field) }} {{ $field === 'projects' ? '(optional)' : '' }}
                        <textarea rows="3" name="{{ $field }}" maxlength="{{ $max }}" @required($field !== 'projects')>{{ old($field, $cv?->{$field}) }}</textarea>
                    </label>
                @endforeach
                <button>Save CV</button>
            </form>
            <div>
                @if($cv)
                    @include('campus.cv',['record'=>['name'=>$student->full_name,'email'=>auth()->user()->email]+(array)$cv])
                    <button type="button" class="ac-print" onclick="window.print()">Print CV / Save PDF</button>
                @else
                    <p class="ac-note">Save your CV to preview, print or apply.</p>
                @endif
            </div>
        </div>
    @else
        <form id="editor" class="ac-panel ac-form ac-grid" action="{{ route('campus.post') }}" method="post">
            @csrf
            <label>Job title<input name="title" required maxlength="120" value="{{ old('title') }}"></label>
            <label>Company<input name="company" required maxlength="120" value="{{ old('company') }}"></label>
            <label>Requirements and work location<textarea name="description" required maxlength="3000">{{ old('description') }}</textarea></label>
            <label>Apply by<input name="deadline" type="date" min="{{ $today }}" required value="{{ old('deadline') }}"></label>
            <button>Publish job</button>
        </form>
    @endif
    <div id="listings" class="ac-panels">
        @forelse($posts as $post)
            @php
                $entries = $applications->get($post->id, collect());
                $open = !$post->closed && $post->deadline >= $today;
            @endphp
            <article class="ac-panel">
                <h2>{{ $post->title }}</h2>
                <div class="ac-line"><b>{{ $post->company }}</b><span>{{ $open ? 'Apply by '.$post->deadline : 'Closed' }}</span></div>
                <p class="ac-copy">{{ $post->description }}</p>
                @if(!$student)
                    <a class="ac-link" href="{{ route('campus.applications',$post->id) }}">Applications ({{ $entries->count() }}) →</a>
                    @if($open)
                        <form class="ac-form" method="post" action="{{ route('campus.close',$post->id) }}" onsubmit="return confirm('Close this listing?')">
                            @csrf<button class="ac-secondary">Close listing</button>
                        </form>
                    @endif
                @elseif($entries->isNotEmpty())
                    <b>Application · {{ $entries->first()->status }}</b>
                @elseif($open && $cv)
                    <form class="ac-form" action="{{ route('campus.apply',$post->id) }}" method="post">
                        @csrf
                        <label><input type="checkbox" name="share" value="1" required> Share my saved CV, name and email with the school careers team for this job.</label>
                        <button>Apply with CV</button>
                    </form>
                @elseif($open)
                    <a href="#editor" class="ac-link">Save a CV to apply ↑</a>
                @endif
            </article>
        @empty <p class="ac-note">No job listings yet.</p> @endforelse
    </div>
    {{ $posts->links('pagination::simple-bootstrap-5') }}
</x-app-layout>