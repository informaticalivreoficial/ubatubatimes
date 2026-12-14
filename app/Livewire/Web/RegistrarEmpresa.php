<?php

namespace App\Livewire\Web;

use App\Models\CatCompany;
use App\Models\Company;
use App\Services\TelegramService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

/**
 * Cadastro público (gratuito) de empresas no Guia de Ubatuba.
 *
 * A empresa entra como pendente (status 0) e aparece no admin para revisão
 * da redação antes de ser publicada. O plano inicial é sempre o Gratuito.
 */
class RegistrarEmpresa extends Component
{
    use WithFileUploads;

    public ?string $alias_name = null;
    public ?string $responsable_name = null;
    public ?string $responsable_email = null;
    public ?string $email = null;
    public ?string $cell_phone = null;
    public ?string $whatsapp = null;

    public $category_id = null;
    public $sub_category_id = null;
    public $subcategories = [];

    public ?string $city = 'Ubatuba';
    public ?string $state = 'SP';
    public ?string $neighborhood = null;
    public ?string $street = null;
    public ?string $number = null;
    public ?string $content = null;

    public ?string $instagram = null;
    public ?string $facebook = null;
    public ?string $url = null;

    public $logo;
    public bool $accept_terms = false;
    public bool $sent = false;

    protected function rules(): array
    {
        return [
            'alias_name' => 'required|string|max:255',
            'responsable_name' => 'required|string|max:255',
            'responsable_email' => 'required|email|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('companies', 'email')],
            'cell_phone' => 'required|string|min:10|max:20',
            'whatsapp' => 'nullable|string|max:20',
            'category_id' => [
                'required',
                Rule::in(CatCompany::whereNull('id_pai')->active()->pluck('id')->all()),
            ],
            'sub_category_id' => [
                'nullable',
                Rule::in(CatCompany::whereNotNull('id_pai')->active()->pluck('id')->all()),
            ],
            'city' => 'required|string|max:255',
            'state' => 'nullable|string|max:2',
            'neighborhood' => 'nullable|string|max:255',
            'street' => 'nullable|string|max:255',
            'number' => 'nullable|string|max:50',
            'content' => 'required|string|min:30|max:3000',
            'instagram' => 'nullable|string|max:255',
            'facebook' => 'nullable|string|max:255',
            'url' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:4096',
            'accept_terms' => 'accepted',
        ];
    }

    protected function messages(): array
    {
        return [
            'email.unique' => 'Já existe uma empresa cadastrada com este e-mail. Se ela é sua, fale com a nossa redação.',
            'accept_terms.accepted' => 'É necessário autorizar a publicação dos dados da empresa no Guia.',
            'content.min' => 'Escreva uma descrição com pelo menos 30 caracteres para os seus clientes.',
        ];
    }

    public function updatedCategoryId($value): void
    {
        $this->sub_category_id = null;

        $this->subcategories = $value
            ? CatCompany::where('id_pai', $value)->active()->orderByRaw('LOWER(title)')->get()
            : [];
    }

    public function submit(): void
    {
        $this->alias_name = trim((string) $this->alias_name);

        $data = $this->validate();

        if (Company::where('alias_name', $this->alias_name)->exists()) {
            $this->addError('alias_name', 'Já existe uma empresa com este nome no Guia. Se ela é sua, fale com a nossa redação.');

            return;
        }

        // Se a subcategoria não pertence ao pilar escolhido, ignora.
        if ($this->sub_category_id) {
            $belongs = CatCompany::where('id', $this->sub_category_id)
                ->where('id_pai', $this->category_id)
                ->exists();

            if (! $belongs) {
                $this->sub_category_id = null;
            }
        }

        $company = Company::create([
            'alias_name' => $this->alias_name,
            'responsable_name' => $this->responsable_name,
            'responsable_email' => $this->responsable_email,
            'email' => $this->email,
            'cell_phone' => $this->cell_phone,
            'whatsapp' => $this->whatsapp ?: $this->cell_phone,
            'category_id' => $this->category_id,
            'sub_category_id' => $this->sub_category_id,
            'company_plan_id' => Company::freePlan()?->id,
            'guia' => true,
            'client' => false,
            'highlight' => false,
            'verified' => false,
            'status' => false,
            'city' => $this->city,
            'state' => $this->state ?: 'SP',
            'neighborhood' => $this->neighborhood,
            'street' => $this->street,
            'number' => $this->number,
            'content' => nl2br(e(trim((string) $this->content))),
            'instagram' => $this->instagram,
            'facebook' => $this->facebook,
            'url' => $this->url,
        ]);

        if ($this->logo) {
            try {
                $manager = new ImageManager(new Driver());
                $path = 'company/' . $company->id . '/' . uniqid() . '.webp';

                $img = $manager->read($this->logo->getRealPath())
                    ->scaleDown(width: 800)
                    ->toWebp(85);

                Storage::disk()->put($path, (string) $img);

                $company->update(['logo' => $path]);
            } catch (Throwable $exception) {
                Log::warning('RegistrarEmpresa: falha ao salvar logo', [
                    'company' => $company->id,
                    'erro' => $exception->getMessage(),
                ]);
            }
        }

        try {
            app(TelegramService::class)->notify('🏪 Nova empresa cadastrada no Guia', [
                'Empresa' => $company->alias_name,
                'Responsável' => $company->responsable_name,
                'E-mail' => $company->email,
                'WhatsApp' => $company->whatsapp,
                'Status' => 'Pendente de aprovação',
            ]);
        } catch (Throwable $exception) {
            Log::warning('RegistrarEmpresa: falha ao notificar Telegram', [
                'erro' => $exception->getMessage(),
            ]);
        }

        $this->reset([
            'alias_name', 'responsable_name', 'responsable_email', 'email',
            'cell_phone', 'whatsapp', 'category_id', 'sub_category_id',
            'neighborhood', 'street', 'number', 'content',
            'instagram', 'facebook', 'url', 'logo', 'accept_terms',
        ]);

        $this->subcategories = [];
        $this->sent = true;
    }

    public function render()
    {
        $pillars = CatCompany::query()
            ->whereNull('id_pai')
            ->active()
            ->orderBy('id')
            ->get();

        if ($this->category_id && empty($this->subcategories)) {
            $this->subcategories = CatCompany::where('id_pai', $this->category_id)
                ->active()
                ->orderByRaw('LOWER(title)')
                ->get();
        }

        return view('livewire.web.registrar-empresa', [
            'pillars' => $pillars,
        ]);
    }
}
