<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\LibraryBook;
use App\Models\LibraryAuthor;
use App\Models\LibraryCategory;
use App\Models\LibraryCopy;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $schoolId = $request->user()->school_id;
        $books = LibraryBook::where('school_id', $schoolId)->with([
            'category' => fn ($q) => $q->where('school_id', $schoolId),
            'author' => fn ($q) => $q->where('school_id', $schoolId),
            'copies' => fn ($q) => $q->where('school_id', $schoolId)->orderBy('copy_code'),
        ])->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->input('search');
            $q->where(fn ($query) => $query->where('title', 'like', '%'.$search.'%')->orWhere('isbn', 'like', '%'.$search.'%'));
        })->orderBy('title')->paginate(20)->withQueryString();

        return view('library.catalog', compact('books'));
    }

    private function bookData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'publisher' => ['nullable', 'string', 'max:120'],
            'published_year' => ['nullable', 'integer', 'min:1', 'max:'.now()->year],
            'category' => ['nullable', 'string', 'max:100'],
            'author' => ['nullable', 'string', 'max:120'],
        ]);
    }

    private function bookFields(int $schoolId, array $data): array
    {
        $data['category_id'] = filled($data['category'] ?? null)
            ? LibraryCategory::firstOrCreate(['school_id' => $schoolId, 'name' => trim($data['category'])])->id : null;
        $data['author_id'] = filled($data['author'] ?? null)
            ? LibraryAuthor::firstOrCreate(['school_id' => $schoolId, 'name' => trim($data['author'])])->id : null;
        unset($data['category'], $data['author']);

        return $data;
    }

    public function store(Request $request)
    {
        $schoolId = $request->user()->school_id;
        $data = $this->bookData($request);
        DB::transaction(function () use ($schoolId, $data) {
            School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
            LibraryBook::create($this->bookFields($schoolId, $data) + ['school_id' => $schoolId]);
        });
        return back()->with('success', 'Book added to school catalog.');
    }

    public function update(Request $request, int $id)
    {
        $schoolId = $request->user()->school_id;
        $data = $this->bookData($request);
        DB::transaction(function () use ($schoolId, $data, $id) {
            School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
            $book = LibraryBook::where('school_id', $schoolId)->findOrFail($id);
            $book->update($this->bookFields($schoolId, $data));
        });
        return back()->with('success', 'Book details updated.');
    }

    public function addCopy(Request $request, int $id)
    {
        $schoolId = $request->user()->school_id;
        $book = LibraryBook::where('school_id', $schoolId)->findOrFail($id);
        $data = $request->validate(['copy_code' => ['required', 'string', 'max:50', Rule::unique('library_copies', 'copy_code')->where('school_id', $schoolId)]]);
        LibraryCopy::create(['school_id' => $schoolId, 'book_id' => $book->id, 'copy_code' => $data['copy_code'], 'status' => 'available']);
        return back()->with('success', 'Physical copy registered.');
    }

    public function copyStatus(Request $request, int $id)
    {
        $schoolId = $request->user()->school_id;
        $data = $request->validate(['status' => ['required', 'in:available,lost,damaged']]);
        DB::transaction(function () use ($schoolId, $id, $data) {
            $copy = LibraryCopy::where('school_id', $schoolId)->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($copy->status === 'issued' || $copy->issues()->active()->exists(), 409, 'Return the active loan before changing copy condition.');
            $copy->update(['status' => $data['status']]);
        });

        return back()->with('success', 'Copy condition updated.');
    }
}
