<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Glacial Studio - Modern Web Development & Digital Solutions')] class extends Component {};

?>

<div class="overflow-x-hidden bg-glacier-950" x-data>
    <livewire:header />
    <main id="main-content">
        <livewire:hero />
        <livewire:about />
        <livewire:hero2 />
        <livewire:products />
        <livewire:testimonials />
        <livewire:services />
        <livewire:contact />
    </main>
    <livewire:footer />
</div>
