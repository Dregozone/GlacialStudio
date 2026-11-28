<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('speaks in one solo voice without placeholders on the homepage', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertDontSee('team of experts')
        ->assertDontSee('our team')
        ->assertDontSee('Project Date')
        ->assertDontSee('We Build')
        ->assertSee('Work directly with the developer')
        ->assertSee('Website');
});

it('no longer calls Meet the Owner a starting point', function () {
    $this->get(route('meet-the-owner'))
        ->assertSuccessful()
        ->assertDontSee('starting point');
});
