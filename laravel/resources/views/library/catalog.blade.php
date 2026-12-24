<x-app-layout title="Library Catalog">
    <div class="p-3 space-y-4">
        <h2 class="text-xl font-bold">Library Catalog &amp; Physical Copies</h2>
        <p>Manage school-owned books and register individual copies before issuing loans.</p>
        <p><a href="{{ route('library.issues.index') }}" class="btn btn-outline-primary">View loans</a></p>
        <details class="border rounded p-3">
            <summary class="font-bold">Add book</summary>
            <form method="POST" action="{{ route('library.catalog.store') }}" class="grid gap-2 mt-2">
                @csrf
                @foreach(['title'=>'Title','isbn'=>'ISBN','author'=>'Author','category'=>'Category','publisher'=>'Publisher','published_year'=>'Publication year'] as $field=>$label)
                    <label for="new-{{ $field }}">{{ $label }}</label><input class="border p-2 rounded" id="new-{{ $field }}" name="{{ $field }}" @required($field === 'title') @if($field === 'published_year') type="number" min="1" max="{{ now()->year }}" @endif>
                @endforeach
                <button class="btn btn-primary" type="submit">Add book</button>
            </form>
        </details>
        <form action="{{ route('library.catalog.index') }}" method="GET"><label for="book-search">Search title or ISBN</label><input id="book-search" name="search" value="{{ request('search') }}" class="border rounded p-2"><button type="submit" class="btn btn-outline-primary">Search</button></form>
        @forelse($books as $book)
            <section class="border rounded p-3">
                <h3 class="font-bold">{{ $book->title }}</h3>
                <p>{{ $book->author?->name ?? 'Author not supplied' }} · {{ $book->category?->name ?? 'Uncategorized' }} · {{ $book->copies->count() }} copies</p>
                <details><summary>Edit book details</summary>
                    <form method="POST" action="{{ route('library.catalog.update', $book->id) }}" class="grid gap-2">
                        @csrf @method('PUT')
                        @foreach(['title'=>'Title','isbn'=>'ISBN','publisher'=>'Publisher','published_year'=>'Publication year'] as $field=>$label)
                            <label for="book-{{ $book->id }}-{{ $field }}">{{ $label }}</label><input class="border rounded p-2" id="book-{{ $book->id }}-{{ $field }}" name="{{ $field }}" value="{{ $book->{$field} }}" @required($field === 'title') @if($field === 'published_year') type="number" min="1" max="{{ now()->year }}" @endif>
                        @endforeach
                        <label for="author-{{ $book->id }}">Author</label><input id="author-{{ $book->id }}" name="author" class="border rounded p-2" value="{{ $book->author?->name }}">
                        <label for="category-{{ $book->id }}">Category</label><input id="category-{{ $book->id }}" name="category" class="border rounded p-2" value="{{ $book->category?->name }}">
                        <button type="submit" class="btn btn-primary">Save details</button>
                    </form>
                </details>
                <form method="POST" action="{{ route('library.catalog.copies.add', $book->id) }}" class="my-3">
                    @csrf <label for="copy-{{ $book->id }}">Unique copy code</label><input id="copy-{{ $book->id }}" name="copy_code" maxlength="50" required class="border rounded p-2"><button class="btn btn-outline-primary" type="submit">Register copy</button>
                </form>
                @foreach($book->copies as $copy)
                    <div class="border-t py-2">{{ $copy->copy_code }} – {{ ucfirst($copy->status) }}
                        @if($copy->status !== 'issued')
                        <form method="POST" action="{{ route('library.catalog.copies.status', $copy->id) }}" class="inline">
                            @csrf <label for="condition-{{ $copy->id }}">Condition</label><select id="condition-{{ $copy->id }}" name="status">
                                @foreach(['available','lost','damaged'] as $condition)<option value="{{ $condition }}" @selected($copy->status === $condition)>{{ ucfirst($condition) }}</option>@endforeach
                            </select><button type="submit" class="btn btn-sm btn-outline-primary">Update</button>
                        </form>
                        @endif
                    </div>
                @endforeach
            </section>
        @empty
            <p>No books found.</p>
        @endforelse
        {{ $books->links() }}
    </div>
</x-app-layout>
