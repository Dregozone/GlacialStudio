<?php

use Livewire\Component;

new class extends Component {
    /**
     * Common questions from people thinking about a project.
     *
     * @return list<array{question: string, answer: string}>
     */
    public function questions(): array
    {
        return [
            [
                'question' => 'How much does a project cost?',
                'answer' => 'Projects start from £999. After a short discovery call you get a fixed quote based on what you need, so there are no surprises.',
            ],
            [
                'question' => 'How long will it take?',
                'answer' => 'A typical small business website takes 2 to 4 weeks, and a larger web application 1 to 3 months. The timeframe is agreed upfront and written into your quote.',
            ],
            [
                'question' => 'Can you host my website?',
                'answer' => 'Yes. I can host and look after your site for a monthly fee, or deploy it to hosting you already have.',
            ],
            [
                'question' => 'Who owns the code?',
                'answer' => 'Once the project is paid for in full, you own the custom work built for you. Open-source tools and third-party services keep their own licences.',
            ],
            [
                'question' => 'What happens after launch?',
                'answer' => 'Every project includes a 30-day warranty, during which I fix any bugs at no cost. After that, maintenance, updates and new features are available on a monthly plan or as needed.',
            ],
            [
                'question' => 'How do payments work?',
                'answer' => 'Usually a deposit to book the work, with the balance due on completion. Larger projects are split into milestones. The exact terms are in your quote, and all prices are in British pounds (GBP).',
            ],
            [
                'question' => 'Do you work with clients outside the UK?',
                'answer' => 'Yes. I am based in the UK and work remotely, so I can work with clients anywhere. Calls are arranged at a time that suits both time zones.',
            ],
            [
                'question' => 'What technology do you use?',
                'answer' => 'Mainly Laravel (PHP), Livewire, Alpine.js and Tailwind CSS, with MySQL or SQLite databases. These are modern, well-supported tools, and I choose what suits each project.',
            ],
        ];
    }

    /**
     * Schema.org FAQPage description of the questions for search engines.
     *
     * @return array<string, mixed>
     */
    public function structuredData(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ], $this->questions()),
        ];
    }
};

?>

<section class="section-padding scroll-mt-20 lg:scroll-mt-24 bg-glacier-950 relative overflow-hidden" id="faq" aria-labelledby="faq-heading">
    <div class="container-custom" x-data="{ shown: false }" x-intersect.once="shown = true">
        <div class="text-center mb-12 lg:mb-16">
            <div
                :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                class="transition-all duration-700"
            >
                <span class="section-label">
                    <i class="fa-solid fa-circle-question text-[10px]" aria-hidden="true"></i>
                    FAQ
                </span>
            </div>
            <h2
                id="faq-heading"
                class="text-3xl sm:text-4xl md:text-5xl font-display font-bold text-white mb-6"
                :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                style="transition: all 0.7s ease; transition-delay: 100ms;"
            >
                Common <span class="gradient-text">Questions</span>
            </h2>
        </div>

        <div class="max-w-3xl mx-auto space-y-3">
            @foreach ($this->questions() as $item)
                <details class="glass-card group overflow-hidden" name="faq">
                    <summary class="flex items-center justify-between gap-4 cursor-pointer list-none p-5 sm:p-6 text-white font-medium rounded-2xl focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-400 [&::-webkit-details-marker]:hidden">
                        <span>{{ $item['question'] }}</span>
                        <i class="fa-solid fa-chevron-down text-sm text-primary-400 transition-transform duration-200 group-open:rotate-180" aria-hidden="true"></i>
                    </summary>
                    <p class="px-5 sm:px-6 pb-5 sm:pb-6 text-glacier-400 leading-relaxed">{{ $item['answer'] }}</p>
                </details>
            @endforeach
        </div>
    </div>

    <script type="application/ld+json">
        {!! json_encode($this->structuredData(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
    </script>
</section>
