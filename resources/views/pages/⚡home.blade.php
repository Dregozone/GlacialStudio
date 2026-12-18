<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app', ['description' => 'Glacial Studio is a UK web development studio building fast, modern websites, web applications and software products, working directly with the developer from first call to launch.'])] #[Title('Glacial Studio - Modern Web Development & Digital Solutions')] class extends Component
{
    /**
     * Schema.org description of the studio for search engines.
     *
     * @return array<string, mixed>
     */
    public function structuredData(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'ProfessionalService',
            '@id' => route('home').'#organization',
            'name' => 'Glacial Studio',
            'description' => 'Web development studio building modern websites, web applications and software products.',
            'url' => route('home'),
            'logo' => asset('img/gs-logo.png'),
            'image' => asset('img/og-image.jpg'),
            'email' => 'hello@glacialstudio.co.uk',
            'areaServed' => ['@type' => 'Country', 'name' => 'United Kingdom'],
            'founder' => ['@type' => 'Person', 'name' => 'Anders Learmonth', 'url' => route('meet-the-owner')],
            'sameAs' => ['https://www.facebook.com/GlacialStudioWebSolutions'],
        ];
    }
};

?>

<div class="overflow-x-hidden bg-glacier-950" x-data>
    <livewire:header />
    <main id="main-content">
        <livewire:hero />
        <livewire:about />
        <livewire:hero2 />
        <livewire:products />
        <livewire:portfolio />
        <livewire:how-i-work />
        <livewire:services />
        <livewire:latest-insights />
        <livewire:faq />
        <livewire:contact />
    </main>
    <livewire:footer />

    <script type="application/ld+json">
        {!! json_encode($this->structuredData(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
    </script>
</div>
