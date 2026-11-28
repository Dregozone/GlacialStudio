<?php

use App\Models\Product;

it('labels every price combination the product cards use', function (array $prices, string $kind, string $label) {
    $product = new Product($prices);

    expect($product->priceKind())->toBe($kind)
        ->and($product->priceLabel())->toBe($label);
})->with([
    'variable' => [['one_time_price' => -1, 'monthly_price' => null, 'yearly_price' => null], 'variable', 'Variable costs'],
    'yearly only' => [['monthly_price' => null, 'yearly_price' => 8999, 'one_time_price' => null], 'yearly', '£8,999 per year'],
    'yearly only with pence' => [['monthly_price' => 0, 'yearly_price' => 29.5, 'one_time_price' => null], 'yearly', '£29.50 per year'],
    'free' => [['monthly_price' => 0, 'yearly_price' => null, 'one_time_price' => null], 'free', 'Free'],
    'free with nothing set' => [[], 'free', 'Free'],
    'one-time' => [['monthly_price' => 4.99, 'yearly_price' => null, 'one_time_price' => 49], 'one_time', '£49.00'],
    'monthly' => [['monthly_price' => 2.99, 'yearly_price' => 29.99, 'one_time_price' => null], 'monthly', '£2.99 / month'],
]);
