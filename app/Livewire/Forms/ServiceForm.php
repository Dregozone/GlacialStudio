<?php

namespace App\Livewire\Forms;

use App\Models\Service;

class ServiceForm extends ContentForm
{
    public ?Service $service = null;

    public string $name = '';

    public string $description = '';

    /** @var list<string> */
    public array $features = [''];

    public ?string $monthly_price = null;

    public ?string $yearly_price = null;

    public ?string $one_time_price = null;

    public ?string $link = null;

    public bool $default = false;

    public bool $active = true;

    protected bool $imageRequired = true;

    /**
     * Fill the form from an existing service.
     */
    public function setService(Service $service): void
    {
        $this->service = $service;
        $this->name = $service->name;
        $this->description = $service->description;
        $this->features = $service->features ?: [''];
        $this->monthly_price = $service->monthly_price === null ? null : (string) $service->monthly_price;
        $this->yearly_price = $service->yearly_price === null ? null : (string) $service->yearly_price;
        $this->one_time_price = $service->one_time_price === null ? null : (string) $service->one_time_price;
        $this->link = $service->link;
        $this->default = (bool) $service->default;
        $this->active = (bool) $service->active;
        $this->img = $service->img;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'features' => ['array', 'max:20'],
            'features.*' => ['nullable', 'string', 'max:255', 'not_regex:/\|/'],
            'monthly_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'yearly_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'one_time_price' => ['nullable', 'numeric', 'min:-1', 'max:1000000'],
            'link' => ['nullable', 'url:http,https', 'max:255'],
            'default' => ['boolean'],
            'active' => ['boolean'],
            ...$this->imageRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'features.*.not_regex' => 'A feature can\'t contain a | character.',
            'image.required' => 'Choose an image.',
        ];
    }

    public function repeatableFields(): array
    {
        return ['features' => ''];
    }

    protected function imageFolder(): string
    {
        return 'services';
    }

    /**
     * Validate and save the service, creating it when new.
     */
    public function save(): Service
    {
        $this->validate();

        $attributes = [
            'name' => trim($this->name),
            'description' => trim($this->description),
            'features' => $this->filledStrings($this->features),
            'monthly_price' => $this->price($this->monthly_price),
            'yearly_price' => $this->price($this->yearly_price),
            'one_time_price' => $this->price($this->one_time_price),
            'link' => blank($this->link) ? null : $this->link,
            'default' => $this->default,
            'active' => $this->active,
            'img' => $this->resolveImage(),
        ];

        if ($this->service === null) {
            $attributes['order'] = (int) Service::query()->max('order') + 1;
            $this->service = Service::query()->create($attributes);
        } else {
            $this->service->update($attributes);
        }

        return $this->service;
    }
}
