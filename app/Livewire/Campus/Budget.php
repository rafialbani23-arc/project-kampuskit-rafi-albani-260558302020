<?php

namespace App\Livewire\Campus;

use App\Models\BudgetTransaction;
use App\Models\MonthlyBudget;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

class Budget extends CampusComponent
{
    use WithPagination;

    #[Locked]
    public ?int $editing = null;

    public string $month = '';

    public string $category = '';

    public mixed $limit = '';

    public array $form = ['title' => '', 'type' => 'expense', 'category' => 'makan', 'amount' => '', 'occurred_on' => ''];

    public function mount(): void
    {
        $this->month = now('Asia/Jakarta')->format('Y-m');
        $this->form['occurred_on'] = now('Asia/Jakarta')->toDateString();
    }

    public function updatedMonth(): void
    {
        $this->resetPage();
        $this->limit = '';
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function save(): void
    {
        $data = $this->formData(['title' => 'required|string|max:255', 'type' => ['required', Rule::in(['income', 'expense'])], 'category' => ['required', Rule::in(array_keys(BudgetTransaction::CATEGORIES))], 'amount' => 'required|integer|min:1|max:1000000000', 'occurred_on' => 'required|date_format:Y-m-d']);
        if ($this->editing) {
            $this->owned(BudgetTransaction::class, $this->editing)->update($data);
        } else {
            $this->createOwned(BudgetTransaction::class, $data);
        }
        $this->resetForm();
        $this->message = 'Transaksi berhasil disimpan.';
    }

    public function resetForm(): void
    {
        $this->editing = null;
        $this->form = ['title' => '', 'type' => 'expense', 'category' => 'makan', 'amount' => '', 'occurred_on' => now('Asia/Jakarta')->toDateString()];
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $row = $this->owned(BudgetTransaction::class, $id);
        $this->editing = $id;
        $this->form = $row->only(['title', 'type', 'category', 'amount']);
        $this->form['occurred_on'] = $row->occurred_on->toDateString();
    }

    public function delete(int $id): void
    {
        $this->owned(BudgetTransaction::class, $id)->delete();
        $this->resetForm();
        $this->message = 'Transaksi dihapus.';
    }

    public function saveLimit(): void
    {
        $this->validate(['month' => 'required|date_format:Y-m', 'limit' => 'required|integer|min:0|max:1000000000']);
        $row = MonthlyBudget::where('user_id', auth()->id())->where('month', $this->month)->first();
        if ($row) {
            $row->update(['amount' => $this->limit]);
        } else {
            $this->createOwned(MonthlyBudget::class, ['month' => $this->month, 'amount' => $this->limit]);
        }
        $this->message = 'Anggaran bulanan disimpan.';
    }

    public function render()
    {
        $valid = validator($this->only('month', 'category'), ['month' => 'required|date_format:Y-m', 'category' => ['nullable', Rule::in(array_keys(BudgetTransaction::CATEGORIES))]]);
        $month = $valid->fails() ? now('Asia/Jakarta')->format('Y-m') : $this->month;
        if ($valid->fails()) {
            $this->setErrorBag($valid->errors());
        }
        $start = CarbonImmutable::createFromFormat('!Y-m', $month);
        $base = BudgetTransaction::where('user_id', auth()->id())->whereBetween('occurred_on', [$start->toDateString(), $start->endOfMonth()->toDateString()]);
        $totals = (clone $base)->selectRaw("COALESCE(SUM(CASE WHEN type='income' THEN amount ELSE 0 END),0) income, COALESCE(SUM(CASE WHEN type='expense' THEN amount ELSE 0 END),0) expense")->first();
        $chart = (clone $base)->where('type', 'expense')->selectRaw('occurred_on, SUM(amount) total')->groupBy('occurred_on')->orderBy('occurred_on')->get();

        return view('campus.budget', ['rows' => (clone $base)->when($this->category && ! $valid->fails(), fn ($q) => $q->where('category', $this->category))->orderByDesc('occurred_on')->orderByDesc('id')->paginate(15), 'totals' => $totals, 'budget' => MonthlyBudget::where('user_id', auth()->id())->where('month', $month)->value('amount'), 'chart' => $chart]);
    }
}
