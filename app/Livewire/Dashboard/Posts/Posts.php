<?php

namespace App\Livewire\Dashboard\Posts;

use App\Models\CatPost;
use App\Models\Post;
use App\Models\User;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Posts extends Component
{
    use WithPagination;

    private const PER_PAGE = 20;

    private const SORTABLE_FIELDS = [
        'title',
        'views',
        'created_at',
        'publish_at',
        'status',
    ];

    public string $filterType = '';
    public string $filterAutor = '';
    public string $filterStatus = '';
    public string $filterCategory = '';
    public $autores = [];
    public $categories = [];

    public int $perPage = self::PER_PAGE;

    protected $paginationTheme = 'bootstrap';

    public string $search = '';

    protected $updatesQueryString = ['search'];

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    #{Url}
    public function updatingSearch(): void
    {
        $this->resetList();
    }

    public function updatedFilterType(): void
    {
        $this->resetList();
    }

    public function updatedFilterAutor(): void
    {
        $this->resetList();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetList();
    }

    public function updatedFilterCategory(): void
    {
        $this->resetList();
    }

    public function updatedSortField(): void
    {
        if (!in_array($this->sortField, self::SORTABLE_FIELDS, true)) {
            $this->sortField = 'created_at';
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

    public function toggleStatus($id)
    {
        $post = Post::findOrFail($id);
        $post->status = !$post->status;
        $post->save();
    }

    public function setDeleteId($id)
    {
        $this->dispatch('swal:confirm', [
            'title' => 'Excluir Post?',
            'text' => 'Essa ação não pode ser desfeita.',
            'icon' => 'warning',
            'confirmButtonText' => 'Sim, excluir',
            'cancelButtonText' => 'Cancelar',
            'confirmEvent' => 'deletePost',
            'confirmParams' => [$id],
        ]);
    }

    #[On('deletePost')]
    public function deletePost($id): void
    {
        $post = Post::findOrFail($id);

        $post->delete();

        $this->dispatch('swal', [
            'title' => 'Excluído!',
            'text'  => 'O Post e todas as imagens foram removidas!',
            'icon'  => 'success',
            'timer' => 2000,
            'showConfirmButton' => false,
        ]);
    }

    public function mount()
    {
        $this->autores = User::query()
            ->whereHas('roles', function ($q) {
                $q->whereIn('name', ['super-admin', 'admin', 'manager']);
            })
            ->orderBy('name')
            ->get();

        $this->categories = CatPost::query()
            ->whereNull('id_pai')
            ->with('children')
            ->orderBy('title')
            ->get();
    }

    public function clearFilters()
    {
        $this->reset([
            'search',
            'filterType',
            'filterAutor',
            'filterStatus',
            'filterCategory',
            'sortField',
            'sortDirection',
        ]);

        $this->sortField = 'created_at';
        $this->sortDirection = 'desc';
        $this->resetList();
    }

    public function render()
    {
        $title = 'Lista de Posts';
        $searchableFields = ['title', 'content', 'slug', 'tags'];

        $sortField = in_array($this->sortField, self::SORTABLE_FIELDS, true)
            ? $this->sortField
            : 'created_at';

        $sortDirection = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        $posts = Post::query()
            ->with(['categoryObject', 'userObject', 'images'])
            ->when($this->search, function ($query) use ($searchableFields) {
                $query->where(function ($q) use ($searchableFields) {
                    foreach ($searchableFields as $field) {
                        $q->orWhere($field, 'LIKE', "%{$this->search}%");
                    }
                });
            })
            ->when($this->filterType, function ($query) {
                $query->where('type', $this->filterType);
            })
            ->when($this->filterAutor, function ($query) {
                $query->where('autor', $this->filterAutor);
            })
            ->when($this->filterStatus !== '', function ($query) {
                $query->where('status', $this->filterStatus === 'published');
            })
            ->when($this->filterCategory !== '', function ($query) {
                $query->where(function ($sub) {
                    $sub->where('category', $this->filterCategory)
                        ->orWhere('cat_pai', $this->filterCategory);
                });
            })
            ->orderBy($sortField, $sortDirection)
            ->paginate($this->perPage);

        return view('livewire.dashboard.posts.posts', [
            'title' => $title,
            'posts' => $posts,
        ]);
    }

    private function resetList(): void
    {
        $this->perPage = self::PER_PAGE;
        $this->resetPage();
    }
}
