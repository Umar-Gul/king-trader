<?php

namespace App\Http\Controllers;

use App\Services\LedgerService;
use Illuminate\Http\Request;

/**
 * Shared behaviour for suppliers and customers (same screens, different model).
 */
abstract class PartyController extends Controller
{
    /** @return class-string<\Illuminate\Database\Eloquent\Model> */
    abstract protected function model(): string;

    /** 'supplier' or 'customer' */
    abstract protected function type(): string;

    protected function extraRules(): array
    {
        return [];
    }

    private function meta(): array
    {
        $type = $this->type();

        return [
            'type' => $type,
            'routeBase' => $type . 's',
            'label' => ucfirst($type),
            'balanceLabel' => $type === 'supplier' ? 'We owe' : 'Owes us',
        ];
    }

    public function index(Request $request)
    {
        $model = $this->model();

        $parties = $model::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $s)->orWhere('phone', 'like', $s)
                    ->orWhere('contact_person', 'like', $s)->orWhere('city', 'like', $s));
            })
            ->when($request->status === 'due', fn ($q) => $q->where('balance', '>', 0))
            ->when($request->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('parties.index', $this->meta() + [
            'parties' => $parties,
            'totalDue' => (float) $model::where('balance', '>', 0)->sum('balance'),
        ]);
    }

    public function create()
    {
        return view('parties.form', $this->meta() + ['party' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $data['balance'] = $data['opening_balance'];
        $party = $this->model()::create($data);

        return redirect()->route($this->type() . 's.show', $party)->with('success', $this->meta()['label'] . ' added.');
    }

    public function show($id, LedgerService $ledger)
    {
        $party = $this->model()::findOrFail($id);

        return view('parties.show', $this->meta() + [
            'party' => $party,
            'statement' => $ledger->statement($party),
        ]);
    }

    public function edit($id)
    {
        return view('parties.form', $this->meta() + ['party' => $this->model()::findOrFail($id)]);
    }

    public function update(Request $request, $id)
    {
        $party = $this->model()::findOrFail($id);
        $data = $this->validated($request, false);
        $party->update($data); // opening balance and running balance are never edited here

        return redirect()->route($this->type() . 's.show', $party)->with('success', $this->meta()['label'] . ' updated.');
    }

    public function destroy($id)
    {
        $party = $this->model()::findOrFail($id);

        if ($party->hasTransactions()) {
            return back()->with('error', 'This ' . $this->type() . ' has a balance or transaction history and cannot be deleted. Mark it inactive instead.');
        }
        $party->delete();

        return redirect()->route($this->type() . 's.index')->with('success', $this->meta()['label'] . ' deleted.');
    }

    private function validated(Request $request, bool $creating): array
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'credit_days' => ['required', 'integer', 'min:0', 'max:365'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ] + $this->extraRules();

        if ($creating) {
            $rules['opening_balance'] = ['required', 'numeric', 'min:0', 'max:99999999999'];
        }

        return $request->validate($rules);
    }
}
