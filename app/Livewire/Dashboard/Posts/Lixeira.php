<?php

namespace App\Livewire\Dashboard\Posts;

use App\Models\Post;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Lixeira extends Component
{
    use WithPagination;

    private const PER_PAGE = 25;

    private const SORTABLE_FIELDS = [
        'title',
        'deleted_at',
        'type',
    ];

    public string $search = '';
    public string $filterType = '';
    public int $perPage = self::PER_PAGE;
    public string $sortField = 'deleted_at';
    public string $sortDirection = 'desc';

    protected $paginationTheme = 'bootstrap';

    public function updatingSearch(): void
    {
        $this->resetList();
    }

    public function updatedFilterType(): void
    {
        $this->resetList();
    }

    public function updatedSortField(): void
    {
        if (!in_array($this->sortField, self::SORTABLE_FIELDS, true)) {
            $this->sortField = 'deleted_at';
        }

        $this->sortDirection = 'desc';
        $this->resetList();
    }

    public function toggleSortDirection(): void
    {
        $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->resetList();
    }

    public function loadMore(): void
    {
        $this->perPage += self::PER_PAGE;
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->filterType = '';
        $this->sortField = 'deleted_at';
        $this->sortDirection = 'desc';
        $this->resetList();
    }

    public function sortBy(string $field): void
    {
        if (!in_array($field, self::SORTABLE_FIELDS, true)) {
            return;
        }

        $this->sortDirection = $this->sortField === $field && $this->sortDirection === 'asc'
            ? 'desc'
            : 'asc';

        $this->sortField = $field;
        $this->resetList();
    }

    public function restore($id): void
    {
        try {
            Post::withTrashed()->findOrFail($id)->restore();

            $this->dispatch('swal:success', [
                'title'             => 'Restaurado!',
                'text'              => 'Post restaurado com sucesso!',
                'timer'             => 2000,
                'showConfirmButton' => false,
            ]);
        } catch (\Exception $e) {
            $this->dispatch('swal:error', [
                'title' => 'Erro!',
                'icon'  => 'error',
                'text'  => 'Não foi possível restaurar o post.',
            ]);
        }
    }

    public function forceDelete($id): void
    {
        $this->dispatch('swal:confirm', [
            'title'             => 'Excluir permanentemente?',
            'text'              => 'Essa ação não pode ser desfeita.',
            'icon'              => 'warning',
            'confirmButtonText' => 'Sim, excluir',
            'cancelButtonText'  => 'Cancelar',
            'confirmEvent'      => 'forceDeletePost',
            'confirmParams'     => [$id],
        ]);
    }

    #[On('forceDeletePost')]
    public function forceDeletePost($id): void
    {
        try {
            Post::withTrashed()->findOrFail($id)->forceDelete();

            $this->dispatch('swal:success', [
                'title'             => 'Excluído!',
                'text'              => 'Post removido permanentemente.',
                'timer'             => 2000,
                'showConfirmButton' => false,
            ]);
        } catch (\Exception $e) {
            $this->dispatch('swal:error', [
                'title' => 'Erro!',
                'icon'  => 'error',
                'text'  => 'Não foi possível excluir o post.',
            ]);
        }
    }

    public function restoreAll(): void
    {
        Post::onlyTrashed()->restore();

        $this->dispatch('swal:success', [
            'title'             => 'Restaurados!',
            'text'              => 'Todos os posts foram restaurados.',
            'timer'             => 2000,
            'showConfirmButton' => false,
        ]);
    }

    public function emptyTrash(): void
    {
        $this->dispatch('swal:confirm', [
            'title'             => 'Esvaziar lixeira?',
            'text'              => 'Todos os posts serão excluídos permanentemente.',
            'icon'              => 'warning',
            'confirmButtonText' => 'Sim, esvaziar',
            'cancelButtonText'  => 'Cancelar',
            'confirmEvent'      => 'confirmEmptyTrash',
            'confirmParams'     => [],
        ]);
    }

    #[On('confirmEmptyTrash')]
    public function confirmEmptyTrash(): void
    {
        try {
            Post::onlyTrashed()->forceDelete();

            $this->dispatch('swal:success', [
                'title'             => 'Lixeira esvaziada!',
                'text'              => 'Todos os posts foram removidos permanentemente.',
                'timer'             => 2000,
                'showConfirmButton' => false,
            ]);
        } catch (\Exception $e) {
            $this->dispatch('swal:error', [
                'title' => 'Erro!',
                'icon'  => 'error',
                'text'  => 'Não foi possível esvaziar a lixeira.',
            ]);
        }
    }

    public function render()
    {
        $sortField = in_array($this->sortField, self::SORTABLE_FIELDS, true)
            ? $this->sortField
            : 'deleted_at';

        $sortDirection = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        $posts = Post::onlyTrashed()
            ->with(['categoryObject', 'userObject', 'images'])
            ->when($this->search, function ($query) {
                $term = '%' . $this->search . '%';

                $query->where(function ($sub) use ($term) {
                    $sub->where('title', 'LIKE', $term)
                        ->orWhere('content', 'LIKE', $term)
                        ->orWhere('slug', 'LIKE', $term);
                });
            })
            ->when($this->filterType, function ($query) {
                $query->where('type', $this->filterType);
            })
            ->orderBy($sortField, $sortDirection)
            ->paginate($this->perPage);

        return view('livewire.dashboard.posts.lixeira', [
            'title' => 'Lixeira de Posts',
            'posts' => $posts,
        ]);
    }

    private function resetList(): void
    {
        $this->perPage = self::PER_PAGE;
        $this->resetPage();
    }
}
