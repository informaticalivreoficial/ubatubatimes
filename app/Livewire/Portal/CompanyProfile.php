<?php

namespace App\Livewire\Portal;

use App\Models\Company;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Dados básicos da empresa autenticada na área do cliente.
 *
 * Nome fantasia, categoria e plano são controlados pela redação; aqui a
 * empresa atualiza responsável, contato, endereço, redes e descrição.
 */
class CompanyProfile extends Component
{
    public ?string $responsable_name = null;
    public ?string $responsable_email = null;
    public ?string $email = null;
    public ?string $phone = null;
    public ?string $cell_phone = null;
    public ?string $whatsapp = null;
    public ?string $additional_email = null;

    public ?string $url = null;
    public ?string $instagram = null;
    public ?string $facebook = null;
    public ?string $linkedin = null;
    public ?string $twitter = null;

    public ?string $zipcode = null;
    public ?string $street = null;
    public ?string $number = null;
    public ?string $complement = null;
    public ?string $neighborhood = null;
    public ?string $city = null;
    public ?string $state = null;

    public ?string $content = null;
    public ?string $opening_hours = null;
    public ?string $video_url = null;

    public bool $saved = false;

    public function mount(): void
    {
        $company = $this->company();

        foreach ($this->fillableFields() as $field) {
            $value = $field === 'content'
                ? $this->plainContent($company->content)
                : $company->{$field};

            $this->{$field} = $value !== null ? (string) $value : null;
        }
    }

    protected function rules(): array
    {
        return [
            'responsable_name' => 'required|string|max:255',
            'responsable_email' => 'required|email|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('companies', 'email')->ignore($this->company()->id),
                function (string $attribute, mixed $value, \Closure $fail) {
                    $duplicate = Company::query()
                        ->whereRaw('LOWER(email) = ?', [mb_strtolower((string) $value)])
                        ->where('id', '!=', $this->company()->id)
                        ->exists();

                    if ($duplicate) {
                        $fail('Já existe outra empresa cadastrada com este e-mail.');
                    }
                },
            ],
            'phone' => 'nullable|string|max:20',
            'cell_phone' => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:20',
            'additional_email' => 'nullable|email|max:255',
            'url' => 'nullable|string|max:255',
            'instagram' => 'nullable|string|max:255',
            'facebook' => 'nullable|string|max:255',
            'linkedin' => 'nullable|string|max:255',
            'twitter' => 'nullable|string|max:255',
            'zipcode' => 'nullable|string|max:20',
            'street' => 'nullable|string|max:255',
            'number' => 'nullable|string|max:50',
            'complement' => 'nullable|string|max:255',
            'neighborhood' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:2',
            'content' => 'nullable|string|min:30|max:3000',
            'opening_hours' => 'nullable|string|max:255',
            'video_url' => 'nullable|string|max:255',
        ];
    }

    protected function messages(): array
    {
        return [
            'responsable_name.required' => 'Informe o nome do responsável.',
            'responsable_email.required' => 'Informe o e-mail do responsável.',
            'responsable_email.email' => 'Informe um e-mail válido para o responsável.',
            'email.required' => 'Informe o e-mail da empresa.',
            'email.email' => 'Informe um e-mail válido para a empresa.',
            'email.unique' => 'Já existe outra empresa cadastrada com este e-mail.',
            'additional_email.email' => 'Informe um e-mail adicional válido.',
            'content.min' => 'Escreva uma descrição com pelo menos 30 caracteres.',
            'state.max' => 'Use a sigla do estado com 2 letras (ex.: SP).',
        ];
    }

    public function save(): void
    {
        $this->saved = false;

        foreach ($this->fillableFields() as $field) {
            if (is_string($this->{$field})) {
                $value = trim($this->{$field});
                $this->{$field} = $value === '' ? null : $value;
            }
        }

        foreach (['email', 'responsable_email', 'additional_email'] as $field) {
            if (is_string($this->{$field})) {
                $this->{$field} = mb_strtolower($this->{$field});
            }
        }

        $data = $this->validate();

        $update = [];

        foreach ($this->fillableFields() as $field) {
            $value = $this->{$field};

            if ($field === 'content') {
                $update[$field] = filled($value) ? nl2br(e(trim($value))) : null;

                continue;
            }

            $update[$field] = filled($value) ? $value : null;
        }

        $company = $this->company();
        $company->update($update);

        $this->saved = true;
    }

    public function render()
    {
        $company = $this->company()->fresh([
            'companyPlan',
            'categoriaObject',
            'subcategoriaObject',
        ]);

        return view('livewire.portal.company-profile', [
            'company' => $company,
            'effectivePlan' => $company->effectivePlan(),
        ]);
    }

    private function company(): Company
    {
        return Auth::guard('company')->user();
    }

    private function fillableFields(): array
    {
        return [
            'responsable_name',
            'responsable_email',
            'email',
            'phone',
            'cell_phone',
            'whatsapp',
            'additional_email',
            'url',
            'instagram',
            'facebook',
            'linkedin',
            'twitter',
            'zipcode',
            'street',
            'number',
            'complement',
            'neighborhood',
            'city',
            'state',
            'content',
            'opening_hours',
            'video_url',
        ];
    }

    private function plainContent(?string $html): string
    {
        $text = preg_replace('/<br\s*\/?>/i', "\n", (string) $html);

        return trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8'));
    }
}
