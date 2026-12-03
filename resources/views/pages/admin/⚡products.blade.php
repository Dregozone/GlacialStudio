<?php

use App\Livewire\Concerns\ManagesContentList;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Products')] class extends Component
{
    use ManagesContentList;

    /**
     * @return class-string<Product>
     */
    protected function modelClass(): string
    {
        return Product::class;
    }

    /**
     * A product's main image and its screenshots, deleted with it.
     *
     * @param  Product  $item
     * @return list<?string>
     */
    protected function imagePathsOf(Model $item): array
    {
        return [$item->img, ...array_column($item->screenshots ?? [], 'img')];
    }
};

?>

<x-admin.content-list
    title="Products"
    noun="product"
    :items="$this->items"
    :create-url="route('admin.products.create')"
    edit-route="admin.products.edit"
    :describe="fn ($product) => $product->priceLabel().' · '.ucfirst($product->audience->value)" />
