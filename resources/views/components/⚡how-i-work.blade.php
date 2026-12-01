<?php

use Livewire\Component;

new class extends Component {
    /**
     * The steps of a project, in order.
     *
     * @return list<array{icon: string, title: string, description: string}>
     */
    public function steps(): array
    {
        return [
            [
                'icon' => 'fa-phone',
                'title' => 'Discovery call',
                'description' => 'A free, no-obligation chat about your goals, your users and what success looks like.',
            ],
            [
                'icon' => 'fa-file-contract',
                'title' => 'Fixed quote and timeframe',
                'description' => 'You get a clear written quote with what is included and when it will be delivered, before any work starts.',
            ],
            [
                'icon' => 'fa-code',
                'title' => 'Build with regular previews',
                'description' => 'I build your project and share working previews along the way, so you can give feedback early.',
            ],
            [
                'icon' => 'fa-rocket',
                'title' => 'Launch',
                'description' => 'I deploy your site or app, check everything works in the real world, and hand over everything you need.',
            ],
            [
                'icon' => 'fa-headset',
                'title' => 'Ongoing support',
                'description' => 'A 30-day bug-fix warranty comes as standard, with maintenance and improvements available afterwards.',
            ],
        ];
    }
};

?>

<section class="section-padding scroll-mt-20 lg:scroll-mt-24 bg-glacier-950 relative overflow-hidden" id="how-i-work" aria-labelledby="how-i-work-heading">
    <div class="container-custom" x-data="{ shown: false }" x-intersect.once="shown = true">
        <div class="text-center mb-16 lg:mb-20">
            <div
                :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                class="transition-all duration-700"
            >
                <span class="section-label">
                    <i class="fa-solid fa-route text-[10px]" aria-hidden="true"></i>
                    Process
                </span>
            </div>
            <h2
                id="how-i-work-heading"
                class="text-3xl sm:text-4xl md:text-5xl font-display font-bold text-white mb-6"
                :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                style="transition: all 0.7s ease; transition-delay: 100ms;"
            >
                How I <span class="gradient-text">Work</span>
            </h2>
            <p
                class="text-lg text-glacier-400 max-w-3xl mx-auto leading-relaxed"
                :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                style="transition: all 0.7s ease; transition-delay: 200ms;"
            >
                Clear deliverables and timeframes agreed upfront, and you work with the developer from start to finish.
            </p>
        </div>

        <ol class="grid sm:grid-cols-2 lg:grid-cols-5 gap-6">
            @foreach ($this->steps() as $index => $step)
                <li
                    class="glass-card p-6 relative"
                    :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-8'"
                    style="transition: all 0.7s ease; transition-delay: {{ 300 + ($index * 100) }}ms;"
                >
                    <div class="flex items-center gap-3 mb-4">
                        <span class="w-11 h-11 bg-primary-500/10 rounded-xl flex items-center justify-center shrink-0">
                            <i class="fa-solid {{ $step['icon'] }} text-primary-400" aria-hidden="true"></i>
                        </span>
                        <span class="text-xs font-semibold text-glacier-400 uppercase tracking-widest font-sans">Step {{ $index + 1 }}</span>
                    </div>
                    <h3 class="text-lg font-display font-semibold text-white mb-2">{{ $step['title'] }}</h3>
                    <p class="text-sm text-glacier-400 leading-relaxed">{{ $step['description'] }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
