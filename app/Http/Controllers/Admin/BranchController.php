<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\Auth\AuthLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller implements HasMiddleware
{
    public function __construct(private readonly AuthLogger $log) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:branches.view', only: ['index']),
            new Middleware('permission:branches.create', only: ['create', 'store']),
            new Middleware('permission:branches.update', only: ['edit', 'update']),
            new Middleware('permission:branches.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $status = $request->query('status');

        $branches = Branch::query()
            ->search($request->query('q'))
            ->when(in_array($status, ['active', 'inactive'], true), fn ($q) => $q->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.branches.index', [
            'branches' => $branches,
            'counts' => ['all' => Branch::count(), 'active' => Branch::where('is_active', true)->count()],
        ]);
    }

    public function create(): View
    {
        return view('admin.branches.form', ['branch' => new Branch(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $branch = Branch::create($this->validated($request));
        $this->log->record('branch.created', $request->user(), ['branch' => $branch->code]);

        return redirect()->route('admin.branches.index')->with('success', "Branch {$branch->name} created.");
    }

    public function edit(Branch $branch): View
    {
        return view('admin.branches.form', ['branch' => $branch]);
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $branch->fill($this->validated($request, $branch));

        if ($branch->isDirty()) {
            $changed = array_keys($branch->getDirty());
            $branch->save();
            $this->log->record('branch.updated', $request->user(), ['branch' => $branch->code, 'fields' => $changed]);
        }

        return redirect()->route('admin.branches.index')->with('success', "Branch {$branch->name} updated.");
    }

    public function destroy(Request $request, Branch $branch): RedirectResponse
    {
        $branch->delete();
        $this->log->record('branch.deleted', $request->user(), ['branch' => $branch->code]);

        return redirect()->route('admin.branches.index')->with('success', "Branch {$branch->name} deleted.");
    }

    private function validated(Request $request, ?Branch $branch = null): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'email' => mb_strtolower(trim((string) $request->input('email'))) ?: null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/', Rule::unique('branches', 'code')->ignore($branch?->id)],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9][0-9\s-]{5,14}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'pincode' => ['nullable', 'digits:6'],
            'is_active' => ['boolean'],
        ], [
            'code.regex' => 'Use capital letters, numbers, dashes or underscores.',
            'phone.regex' => 'Enter a valid phone number.',
        ]);
    }
}
