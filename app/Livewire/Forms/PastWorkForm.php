<?php

namespace App\Livewire\Forms;

use App\Models\PastWork;

class PastWorkForm extends ContentForm
{
    public ?PastWork $pastWork = null;

    public string $name = '';

    public string $description = '';

    public string $type = '';

    public bool $active = true;

    protected bool $imageRequired = true;

    /**
     * Fill the form from existing past work.
     */
    public function setPastWork(PastWork $pastWork): void
    {
        $this->pastWork = $pastWork;
        $this->name = $pastWork->name;
        $this->description = $pastWork->description;
        $this->type = $pastWork->type;
        $this->active = (bool) $pastWork->active;
        $this->img = $pastWork->img;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'type' => ['required', 'string', 'max:100'],
            'active' => ['boolean'],
            ...$this->imageRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return ['image.required' => 'Choose an image.'];
    }

    public function repeatableFields(): array
    {
        return [];
    }

    protected function imageFolder(): string
    {
        return 'work';
    }

    /**
     * Validate and save the past work, creating it when new.
     */
    public function save(): PastWork
    {
        $this->validate();

        $attributes = [
            'name' => trim($this->name),
            'description' => trim($this->description),
            'type' => trim($this->type),
            'active' => $this->active,
            'img' => $this->resolveImage(),
        ];

        if ($this->pastWork === null) {
            $attributes['order'] = (int) PastWork::query()->max('order') + 1;
            $this->pastWork = PastWork::query()->create($attributes);
        } else {
            $this->pastWork->update($attributes);
        }

        return $this->pastWork;
    }
}
