<?php

namespace App\Livewire\Web;

use App\Models\CatCompany;
use App\Models\Company;
use Livewire\Component;
use Livewire\WithPagination;

class GuiaCategoria extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $slug = '';

    public string $search = '';

    public ?string $subcategoryId = null;

    public ?string $neighborhood = null;

    public string $sort = 'relevance';

    public $categoria = null;

    protected $queryString = [
        'search'        => ['except' => ''],
        'subcategoryId' => ['except' => ''],
        'neighborhood'  => ['except' => ''],
        'sort'          => ['except' => 'relevance'],
    ];

    public function mount(string $slug): void
    {
        $this->slug = $slug;
        $this->categoria = CatCompany::where('slug', $slug)->active()->first();

        abort_if(! $this->categoria, 404);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSubcategoryId(): void
    {
        $this->resetPage();
    }

    public function updatedNeighborhood(): void
    {
        $this->resetPage();
    }

    public function updatingSort(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'subcategoryId', 'neighborhood', 'sort']);
        $this->resetPage();
    }

    public function render()
    {
        $subcategories = CatCompany::where('id_pai', $this->categoria->id)
            ->active()
            ->orderByRaw('LOWER(title)')
            ->get();

        $neighborhoods = Company::query()
            ->available()
            ->where('category_id', $this->categoria->id)
            ->whereNotNull('neighborhood')
            ->where('neighborhood', '!=', '')
            ->distinct()
            ->orderBy('neighborhood')
            ->pluck('neighborhood');

        $query = Company::query()
            ->withPlanRanking()
            ->with([
                'images',
                'categoriaObject:id,slug,title',
                'subcategoriaObject:id,slug,title',
                'companyPlan',
            ])
            ->available();

        // Sem busca: filtra pela categoria atual (pilar do guia)
        if (empty($this->search)) {
            $query->where('companies.category_id', $this->categoria->id);
        } else {
            $query->search($this->search);
        }

        // Subcategoria filtra em ambos os cenários
        $query->when($this->subcategoryId, function ($q) {
            $q->where('companies.sub_category_id', $this->subcategoryId);
        });

        $query->when($this->neighborhood, function ($q) {
            $q->where('companies.neighborhood', $this->neighborhood);
        });

        match ($this->sort) {
            'name' => $query->orderByRaw('LOWER(companies.alias_name) ASC'),
            'views' => $query->orderByDesc('companies.views'),
            'recent' => $query->orderByDesc('companies.created_at'),
            default => $query->orderByCommercialRelevance(),
        };

        $empresas = $query->paginate(12);

        return view('web.livewire.guia-categoria', [
            'empresas'      => $empresas,
            'subcategories' => $subcategories,
            'neighborhoods' => $neighborhoods,
        ]);
    }
}
