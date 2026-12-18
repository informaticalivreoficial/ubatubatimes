<?php

namespace App\Livewire\Dashboard\Companies;

use App\Models\CatCompany;
use App\Models\Company;
use App\Models\CompanyPlan;
use App\Models\Config;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Companies extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    private const PER_PAGE = 18;

    private const SORTABLE_FIELDS = [
        'alias_name',
        'social_name',
        'responsable_name',
        'views',
        'created_at',
    ];

    public string $search = '';

    public string $status = '';

    public string $category = '';

    public string $plan = '';

    public int $perPage = self::PER_PAGE;

    public string $sortField = 'alias_name';

    public string $sortDirection = 'asc';

    public ?int $delete_id = null;

    public $showCompanyModal = false;
    public $companySelected;

    #{Url}
    public function updatingSearch(): void
    {
        $this->resetList();
    }

    public function updatedStatus(): void
    {
        $this->resetList();
    }

    public function updatedCategory(): void
    {
        $this->resetList();
    }

    public function updatedPlan(): void
    {
        $this->resetList();
    }

    public function updatedSortField(): void
    {
        if (!in_array($this->sortField, self::SORTABLE_FIELDS, true)) {
            $this->sortField = 'alias_name';
        }

        $this->sortDirection = 'asc';
        $this->resetList();
    }

    public function toggleSortDirection(): void
    {
        $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->resetList();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->category = '';
        $this->plan = '';
        $this->sortField = 'alias_name';
        $this->sortDirection = 'asc';
        $this->resetList();
    }

    public function loadMore(): void
    {
        $this->perPage += self::PER_PAGE;
    }

    public function sortBy(string $field): void
    {
        if (!in_array($field, self::SORTABLE_FIELDS, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetList();
    }

    public function toggleHighlight(Company $company)
    {
        $company->highlight = !$company->highlight;
        $company->save();
    }

    public function toggleStatus($id)
    {
        $company = Company::findOrFail($id);
        $company->status = !$company->status;
        $company->save();
    }

    public function setDeleteId($id)
    {
        $this->dispatch('swal:confirm', [
            'title' => 'Excluir Empresa?',
            'text' => 'Essa ação não pode ser desfeita.!',
            'showConfirmButton' => false,
            'icon' => 'warning',
            'confirmButtonText' => 'Sim, excluir',
            'cancelButtonText' => 'Cancelar',
            'confirmEvent' => 'deleteCompany',
            'confirmParams' => [$id],
        ]);
    }

    #[On('deleteCompany')]
    public function deleteCompany($id): void
    {
        try {
            $company = Company::findOrFail($id);

            //$folder = 'company/' . $company->id;
            //Storage::disk()->deleteDirectory($folder);

            // $logoPath = $company->logo;
            // if ($logoPath && Storage::disk()->exists($logoPath)) {
            //     Storage::disk()->delete($logoPath);
            // }

            // $metaimgPath = $company->metaimg;
            // if ($metaimgPath && Storage::disk()->exists($metaimgPath)) {
            //     Storage::disk()->delete($metaimgPath);
            // }

            $company->delete();

            $this->delete_id = null;

            $this->dispatch('swal:success', [
                'title' => 'Excluído!',
                'text' => 'Empresa removida com sucesso!',
                'timer' => 2000,
                'showConfirmButton' => false
            ]);
        } catch (\Exception $e) {
            $this->dispatch('swal:error', [
                'title' => 'Erro!',
                'icon'  => 'error',
                'text'  => 'Não foi possível excluir a empresa.',
            ]);
        }
    }

    public function applyWatermark(Company $company)
    {
        $config = Config::first();

        if (!$config || !$config->watermark) {
            $this->dispatch('swal:error', [
                'title' => false,
                'text' => 'Nenhuma marca d’água configurada!',
                'timer' => 2000,
                'showConfirmButton' => false
            ]);
            return;
        }

        if (!Storage::disk()->exists($config->watermark)) {
            $this->dispatch('swal:error', [
                'title' => false,
                'text' => 'Arquivo de marca d’água não encontrado!',
                'timer' => 2000,
                'showConfirmButton' => false
            ]);
            return;
        }

        $manager = new ImageManager(new Driver());

        $watermark = $manager->read(Storage::disk()->get($config->watermark));

        foreach ($company->images as $image) {
            if ($image->watermark) {
                continue; // pula se já tiver marca
            }

            if (Storage::disk()->exists($image->path)) {
                $img = $manager->read(Storage::disk()->get($image->path));
                $img->place($watermark, 'bottom-right', 30, 30);

                Storage::disk()->put($image->path, (string) $img->encode());

                $image->update([
                    'watermark' => true
                ]);
            }
        }

        $this->dispatch('swal:success', [
            'title' => false,
            'text' => 'Marca d’água aplicada!',
            'timer' => 2000,
            'showConfirmButton' => false
        ]);

        $company->refresh();
    }

    public function render()
    {
        $title = 'Lista de Empresas';

        $sortField = in_array($this->sortField, self::SORTABLE_FIELDS, true)
            ? $this->sortField
            : 'alias_name';

        $sortDirection = $this->sortDirection === 'desc' ? 'desc' : 'asc';

        $companies = Company::query()
            ->with(['companyPlan', 'categoriaObject', 'subcategoriaObject'])
            ->withCount('invoices')
            ->when($this->search, function ($query) {
                $term = '%' . $this->search . '%';

                $query->where(function ($sub) use ($term) {
                    $sub->where('alias_name', 'LIKE', $term)
                        ->orWhere('social_name', 'LIKE', $term)
                        ->orWhere('email', 'LIKE', $term)
                        ->orWhere('responsable_name', 'LIKE', $term);
                });
            })
            ->when($this->status !== '', function ($query) {
                $query->where('status', $this->status === 'active');
            })
            ->when($this->category !== '', function ($query) {
                $query->where(function ($sub) {
                    $sub->where('category_id', $this->category)
                        ->orWhere('sub_category_id', $this->category);
                });
            })
            ->when($this->plan !== '', function ($query) {
                if ($this->plan === 'none') {
                    $query->whereNull('company_plan_id');
                } else {
                    $query->where('company_plan_id', (int) $this->plan);
                }
            })
            ->orderBy($sortField, $sortDirection)
            ->paginate($this->perPage);

        $categories = CatCompany::query()
            ->whereNull('id_pai')
            ->with('children')
            ->orderBy('title')
            ->get();

        $plans = CompanyPlan::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('livewire.dashboard.companies.companies', [
            'companies' => $companies,
            'categories' => $categories,
            'plans' => $plans,
        ])->with('title', $title);
    }

    private function resetList(): void
    {
        $this->perPage = self::PER_PAGE;
        $this->resetPage();
    }
}
