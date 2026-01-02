<?php
namespace App\Livewire;

use Livewire\Component;

class CustomerSearch extends Component
{
    public $search = '';

    public function mount()
    {
        $this->search = request()->get('search', '');
    }

    public function updatedSearch($value)
    {
        $query = new \Illuminate\Support\Collection(request()->query());
        $query->put('search', $value);
        $query->put('pppoe_page', 1);
        $query->put('hotspot_page', 1);

        return redirect()->route('customer.index', $query->toArray());
    }

    public function render()
    {
        return view('livewire.customer-search');
    }
}
