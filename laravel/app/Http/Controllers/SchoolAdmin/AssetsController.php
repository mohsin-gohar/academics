<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, School, SchoolAsset, SchoolAssetMaintenance, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AssetsController extends Controller
{
    private function school(Request $request): int
    {
        abort_unless($request->user()->school_id && $request->user()->can('school.manage'), 403);
        return $request->user()->school_id;
    }

    private function lockSchool(Request $request, int $school): void
    {
        abort_unless(School::whereKey($school)->lockForUpdate()->firstOrFail()->isAccessible()
            && User::whereKey($request->user()->id)->where('school_id', $school)
                ->where('role', $request->user()->role)->where('is_active', true)->exists(), 403);
    }

    private function asset(int $school, int $id): SchoolAsset
    {
        return SchoolAsset::where('school_id', $school)->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    private function audit(Request $request, string $type, int $id, string $verb): void
    {
        ActivityLog::create(['user_id' => $request->user()->id, 'entity_type' => $type, 'entity_id' => $id,
            'action' => 'assets.'.$verb, 'description' => 'School asset register operation recorded.']);
    }

    public function index(Request $request)
    {
        $school = $this->school($request);
        $status = $request->validate(['status'=>'nullable|in:in_service,maintenance,retired'])['status'] ?? null;
        $counts = SchoolAsset::where('school_id',$school)->selectRaw('status, count(*) AS total')->groupBy('status')->pluck('total','status');
        $assets = SchoolAsset::where('school_id', $school)->when($status, fn ($q) => $q->where('status', $status))
            ->withCount(['maintenance' => fn ($q) => $q->where('school_id',$school)])->orderBy('code')->paginate(20)->withQueryString();
        $jobs = SchoolAssetMaintenance::where('school_id', $school)->with(['asset' => fn ($q) => $q->where('school_id',$school)])
            ->latest('id')->paginate(15,['*'],'maintenance_page')->withQueryString();
        return view('school-admin.assets', compact('assets','jobs','counts','status'));
    }

    public function save(Request $request, ?int $id = null)
    {
        $school = $this->school($request);
        if (is_string($request->code)) $request->merge(['code' => Str::upper(trim($request->code))]);
        $data = $request->validate(['code'=>'required|string|max:50|regex:/^[A-Z0-9][A-Z0-9_-]*$/',
            'name'=>'required|string|max:100','category'=>'required|string|max:60',
            'location'=>'nullable|string|max:100','acquired_on'=>'nullable|date|before_or_equal:today']);
        DB::transaction(function () use ($request,$school,$id,$data) {
            $this->lockSchool($request,$school);
            $asset = $id ? $this->asset($school,$id) : new SchoolAsset(['school_id'=>$school]);
            if ($asset->exists && $asset->status === 'retired') throw ValidationException::withMessages(['status'=>'Retired assets retain their historical record.']);
            if ($asset->exists && $data['code'] !== $asset->code && $asset->maintenance()->exists()) {
                throw ValidationException::withMessages(['code'=>'Assets with maintenance history must retain their code.']);
            }
            $q = SchoolAsset::where('school_id',$school)->whereRaw('UPPER(code) = ?',[$data['code']]);
            if ($id) $q->where('id','!=',$id);
            if ($q->exists()) throw ValidationException::withMessages(['code'=>'An asset with this code already exists.']);
            $asset->fill($data)->save();
            $this->audit($request,'school_asset',$asset->id,$id?'updated':'created');
        });
        return back()->with('success','Asset saved.');
    }

    public function retire(Request $request, int $id)
    {
        $school = $this->school($request);
        DB::transaction(function () use ($request,$school,$id) {
            $this->lockSchool($request,$school);
            $asset = $this->asset($school,$id);
            if ($asset->status === 'retired') return;
            if ($asset->status !== 'in_service' || $asset->maintenance()->where('school_id',$school)->where('status','open')->exists()) {
                throw ValidationException::withMessages(['status'=>'Close the maintenance request before retiring this asset.']);
            }
            $asset->update(['status'=>'retired']);
            $this->audit($request,'school_asset',$asset->id,'retired');
        });
        return back()->with('success','Asset retired; maintenance history retained.');
    }

    public function openMaintenance(Request $request, int $id)
    {
        $school = $this->school($request);
        $data = $request->validate(['issue'=>'required|string|max:200','scheduled_on'=>'nullable|date']);
        DB::transaction(function () use ($request,$school,$id,$data) {
            $this->lockSchool($request,$school);
            $asset = $this->asset($school,$id);
            if ($asset->status !== 'in_service' || $asset->maintenance()->where('school_id',$school)->where('status','open')->exists()) {
                throw ValidationException::withMessages(['status'=>'Only an in-service asset without open maintenance can start a request.']);
            }
            $job = SchoolAssetMaintenance::create($data + ['school_id'=>$school,'school_asset_id'=>$asset->id,'created_by'=>$request->user()->id]);
            $asset->update(['status'=>'maintenance']);
            $this->audit($request,'school_asset_maintenance',$job->id,'maintenance.opened');
        });
        return back()->with('success','Maintenance request recorded.');
    }

    public function closeMaintenance(Request $request, int $id)
    {
        $school = $this->school($request);
        $data = $request->validate(['resolution'=>'required|string|max:1000', 'closed_on'=>'required|date|before_or_equal:today']);
        DB::transaction(function () use ($request,$school,$id,$data) {
            $this->lockSchool($request,$school);
            $job = SchoolAssetMaintenance::where('school_id',$school)->whereKey($id)->lockForUpdate()->firstOrFail();
            $asset = $this->asset($school,$job->school_asset_id);
            if ($job->status === 'completed') return;
            if ($job->status !== 'open' || $asset->status !== 'maintenance') {
                throw ValidationException::withMessages(['status'=>'This request is not in a closable maintenance state.']);
            }
            if (\Illuminate\Support\Carbon::parse($data['closed_on'])->lt($job->created_at->copy()->startOfDay())) {
                throw ValidationException::withMessages(['closed_on'=>'Completion date must not precede the request date.']);
            }
            $job->update($data + ['status'=>'completed']);
            $asset->update(['status'=>'in_service']);
            $this->audit($request,'school_asset_maintenance',$job->id,'maintenance.completed');
        });
        return back()->with('success','Maintenance completed; asset returned to service.');
    }
}
