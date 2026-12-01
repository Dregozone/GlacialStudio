<?php

use App\Enums\BudgetBand;
use App\Enums\PageEventName;
use App\Enums\ProjectTimeline;
use App\Enums\ProjectType;
use App\Enums\StudioAvailability;
use App\Models\ContactMessage;
use App\Models\PageEvent;
use App\Services\TurnstileVerifier;
use App\Support\ContactInputSanitizer;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Spatie\Honeypot\Exceptions\SpamException;
use Spatie\Honeypot\Http\Livewire\Concerns\HoneypotData;
use Spatie\Honeypot\SpamProtection;

new class extends Component {
    public string $name = '';

    public string $email = '';

    public string $message = '';

    public string $projectType = '';

    public string $budget = '';

    public string $timeline = '';

    public string $referralSource = '';

    public string $cfTurnstileResponse = '';

    public HoneypotData $honeypotData;

    public ?string $successMessage = null;

    /**
     * Bumped on every submit so the error summary is re-created, re-announced and re-focused each time.
     */
    public int $submissionAttempts = 0;

    public function mount(): void
    {
        $this->name = (string) old('name', $this->name);
        $this->email = (string) old('email', $this->email);
        $this->message = (string) old('message', $this->message);
        $this->projectType = (string) old('project_type', ProjectType::tryFrom((string) request()->query('type'))?->value ?? '');
        $this->budget = (string) old('budget', '');
        $this->timeline = (string) old('timeline', '');
        $this->referralSource = (string) old('referral_source', '');
        $this->honeypotData = new HoneypotData();
    }

    public function submit(): void
    {
        try {
            app(SpamProtection::class)->check($this->honeypotData->toArray());
        } catch (SpamException) {
            $this->reset(['name', 'email', 'message', 'projectType', 'budget', 'timeline', 'referralSource']);
            $this->honeypotData = new HoneypotData();
            $this->successMessage = 'Message sent successfully!';

            return;
        }

        $this->successMessage = null;
        $this->resetValidation();
        $this->submissionAttempts++;

        if (empty($this->cfTurnstileResponse)) {
            $this->addError('cfTurnstileResponse', 'Please complete the security check.');

            return;
        }

        if (! app(TurnstileVerifier::class)->verify($this->cfTurnstileResponse, 'contact', request()->ip())) {
            $this->cfTurnstileResponse = '';
            $this->dispatch('turnstile-reset');
            $this->addError('cfTurnstileResponse', 'Security check failed. Please try again.');

            return;
        }

        $sanitizer = app(ContactInputSanitizer::class);

        [
            'name' => $this->name,
            'email' => $this->email,
            'message' => $this->message,
        ] = $sanitizer->sanitize($this->name, $this->email, $this->message);

        $qualifiers = $sanitizer->sanitizeQualifiers($this->projectType, $this->budget, $this->timeline, $this->referralSource);
        $this->referralSource = (string) $qualifiers['referral_source'];

        $validated = Validator::make(
            ['name' => $this->name, 'email' => $this->email, 'message' => $this->message, ...$qualifiers],
            ContactInputSanitizer::rules(),
        )->validate();

        ContactMessage::query()->create($validated);

        PageEvent::record(request(), PageEventName::FormSubmit, 'contact', '/');

        $this->reset(['name', 'email', 'message', 'projectType', 'budget', 'timeline', 'referralSource', 'cfTurnstileResponse']);
        $this->honeypotData = new HoneypotData();
        $this->successMessage = 'Message sent successfully!';
        $this->dispatch('turnstile-reset');
    }

    public function availability(): StudioAvailability
    {
        return StudioAvailability::current();
    }

    /**
     * The booking link, shown only when one is set and the studio is taking work.
     */
    public function bookingUrl(): ?string
    {
        $bookingUrl = config('studio.booking_url');

        return filled($bookingUrl) && $this->availability()->isAcceptingWork() ? $bookingUrl : null;
    }
};

?>

<section class="section-padding scroll-mt-20 lg:scroll-mt-24 bg-glacier-950 relative" id="contact">
    <div class="container-custom" x-data="{ shown: false }" x-intersect.once="shown = true">
        {{-- Section Header --}}
        <div class="text-center mb-16 lg:mb-20">
            <div
                :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                class="transition-all duration-700"
            >
                <span class="section-label">
                    <i class="fa-solid fa-envelope text-[10px]" aria-hidden="true"></i>
                    Contact
                </span>
            </div>
            <h2
                class="text-3xl sm:text-4xl md:text-5xl font-display font-bold text-white mb-6"
                :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                style="transition: all 0.7s ease; transition-delay: 100ms;"
            >
                Get in <span class="gradient-text">Touch</span>
            </h2>
            <p
                class="text-lg text-glacier-400 max-w-3xl mx-auto leading-relaxed"
                :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                style="transition: all 0.7s ease; transition-delay: 200ms;"
            >
                Ready to start your next project? Let's talk about how I can bring your vision to life.
            </p>
        </div>

        {{-- Availability Notice --}}
        @php
            $availability = $this->availability();
            $bannerStyles = match ($availability) {
                \App\Enums\StudioAvailability::Available => ['box' => 'bg-emerald-500/10 border-emerald-500/20', 'iconBox' => 'bg-emerald-500/20 text-emerald-400', 'icon' => 'fa-circle-check', 'title' => 'text-emerald-300', 'text' => 'text-emerald-200/80'],
                \App\Enums\StudioAvailability::Limited => ['box' => 'bg-amber-500/10 border-amber-500/20', 'iconBox' => 'bg-amber-500/20 text-amber-400', 'icon' => 'fa-hourglass-half', 'title' => 'text-amber-300', 'text' => 'text-amber-300/80'],
                \App\Enums\StudioAvailability::Waitlist => ['box' => 'bg-primary-500/10 border-primary-500/20', 'iconBox' => 'bg-primary-500/20 text-primary-300', 'icon' => 'fa-calendar', 'title' => 'text-primary-200', 'text' => 'text-primary-100/80'],
            };
        @endphp
        <div
            class="max-w-2xl mx-auto mb-12"
            :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
            style="transition: all 0.7s ease; transition-delay: 300ms;"
        >
            <div class="border rounded-2xl p-6 text-center backdrop-blur-xs {{ $bannerStyles['box'] }}" role="status" data-availability="{{ $availability->value }}">
                <div class="flex items-center justify-center mb-3">
                    <div class="w-11 h-11 rounded-xl flex items-center justify-center mr-3 {{ $bannerStyles['iconBox'] }}">
                        <i class="fa-solid {{ $bannerStyles['icon'] }}" aria-hidden="true"></i>
                    </div>
                    <h3 class="text-lg font-display font-semibold {{ $bannerStyles['title'] }}">{{ $availability->bannerTitle() }}</h3>
                </div>
                <p class="leading-relaxed text-sm {{ $bannerStyles['text'] }}">
                    {{ $availability->bannerText() }}
                </p>
            </div>
        </div>

        {{-- Contact Info Grid --}}
        <div
            class="grid md:grid-cols-2 gap-8 lg:gap-12 max-w-4xl mx-auto"
            :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
            style="transition: all 0.7s ease; transition-delay: 400ms;"
        >
            {{-- Contact Details --}}
            <div class="space-y-8">
                <div>
                    <h3 class="text-2xl font-display font-semibold text-white mb-5">
                        Contact Information
                    </h3>
                    <p class="text-glacier-400 leading-relaxed">
                        @if ($availability->isAcceptingWork())
                            Fill in the form with as much or as little detail as you like, or email me directly.
                        @else
                            I'm fully booked right now, but leave your details and I'll be in touch when a slot opens up. General enquiries are always welcome.
                        @endif
                    </p>
                </div>

                <div class="space-y-5">
                    <div class="flex items-center space-x-4 group">
                        <div class="w-11 h-11 bg-primary-500/10 rounded-xl flex items-center justify-center group-hover:bg-primary-500/20 transition-colors duration-300 shrink-0">
                            <i class="fa-solid fa-envelope text-primary-400 text-sm" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold text-white text-sm font-sans">Email</h4>
                            <p class="text-glacier-400 text-sm">hello@glacialstudio.co.uk</p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-4 group">
                        <div class="w-11 h-11 bg-accent-500/10 rounded-xl flex items-center justify-center group-hover:bg-accent-500/20 transition-colors duration-300 shrink-0">
                            <i class="fa-solid fa-location-dot text-accent-400 text-sm" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold text-white text-sm font-sans">Location</h4>
                            <p class="text-glacier-400 text-sm">United Kingdom</p>
                        </div>
                    </div>

                    <div class="flex items-center space-x-4 group">
                        <div class="w-11 h-11 bg-cyan-500/10 rounded-xl flex items-center justify-center group-hover:bg-cyan-500/20 transition-colors duration-300 shrink-0">
                            <i class="fa-brands fa-facebook text-cyan-400 text-sm" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold text-white text-sm font-sans">Social Media</h4>
                            <a href="https://www.facebook.com/GlacialStudioWebSolutions" target="_blank" rel="noreferrer"
                                class="text-primary-400 hover:text-primary-300 transition-colors duration-200 text-sm">
                                Follow Glacial Studio on Facebook
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Contact Form --}}
            <div class="glass-card p-7 sm:p-8">
                <h3 class="text-xl font-display font-semibold text-white mb-5">
                    {{ $availability->formHeading() }}
                </h3>

                @if ($successMessage || session('success'))
                    <div class="mb-4 rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300" role="status">
                        {{ $successMessage ?? session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div id="contact-error-summary"
                        wire:key="contact-error-summary-{{ $submissionAttempts }}"
                        x-init="$el.focus()"
                        tabindex="-1"
                        class="mb-4 rounded-xl border border-rose-500/20 bg-rose-500/10 px-4 py-3 text-sm text-rose-200 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-rose-400/60"
                        role="alert">
                        Please correct the highlighted fields and try again.
                    </div>
                @endif

                <form method="POST" action="{{ route('contact.submit') }}" wire:submit="submit" class="space-y-4" novalidate data-track-form="contact">
                    @csrf

                    <div>
                        <label for="contact-name" class="block text-xs font-medium text-glacier-300 mb-2 font-sans">Name</label>
                        <input id="contact-name" type="text" name="name" wire:model="name" required
                            @error('name') aria-invalid="true" aria-describedby="contact-name-error" @enderror
                            @class([
                                'w-full rounded-xl bg-white/5 px-4 py-3 text-sm text-white placeholder-glacier-500 focus:outline-hidden focus:ring-2',
                                'border border-white/6 focus:ring-primary-500/30' => ! $errors->has('name'),
                                'border border-rose-500/40 focus:ring-rose-500/30' => $errors->has('name'),
                            ])>
                        @error('name')
                            <p id="contact-name-error" class="mt-2 text-xs text-rose-300">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="contact-email" class="block text-xs font-medium text-glacier-300 mb-2 font-sans">Email</label>
                        <input id="contact-email" type="email" name="email" wire:model="email" required
                            @error('email') aria-invalid="true" aria-describedby="contact-email-error" @enderror
                            @class([
                                'w-full rounded-xl bg-white/5 px-4 py-3 text-sm text-white placeholder-glacier-500 focus:outline-hidden focus:ring-2',
                                'border border-white/6 focus:ring-primary-500/30' => ! $errors->has('email'),
                                'border border-rose-500/40 focus:ring-rose-500/30' => $errors->has('email'),
                            ])>
                        @error('email')
                            <p id="contact-email-error" class="mt-2 text-xs text-rose-300">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="contact-message" class="block text-xs font-medium text-glacier-300 mb-2 font-sans">Message</label>
                        <textarea id="contact-message" rows="3" name="message" wire:model="message" required
                            @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror @class([
                            'w-full resize-none rounded-xl bg-white/5 px-4 py-3 text-sm text-white placeholder-glacier-500 focus:outline-hidden focus:ring-2',
                            'border border-white/6 focus:ring-primary-500/30' => ! $errors->has('message'),
                            'border border-rose-500/40 focus:ring-rose-500/30' => $errors->has('message'),
                        ])></textarea>
                        @error('message')
                            <p id="contact-message-error" class="mt-2 text-xs text-rose-300">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        @foreach ([
                            ['id' => 'contact-project-type', 'name' => 'project_type', 'model' => 'projectType', 'label' => 'Project type', 'options' => \App\Enums\ProjectType::cases()],
                            ['id' => 'contact-budget', 'name' => 'budget', 'model' => 'budget', 'label' => 'Budget', 'options' => \App\Enums\BudgetBand::cases()],
                            ['id' => 'contact-timeline', 'name' => 'timeline', 'model' => 'timeline', 'label' => 'Timeline', 'options' => \App\Enums\ProjectTimeline::cases()],
                        ] as $select)
                            <div>
                                <label for="{{ $select['id'] }}" class="block text-xs font-medium text-glacier-300 mb-2 font-sans">{{ $select['label'] }} <span class="text-glacier-500">(optional)</span></label>
                                <select id="{{ $select['id'] }}" name="{{ $select['name'] }}" wire:model="{{ $select['model'] }}"
                                    @error($select['name']) aria-invalid="true" aria-describedby="{{ $select['id'] }}-error" @enderror
                                    class="w-full rounded-xl bg-glacier-900 border border-white/6 px-4 py-3 text-sm text-white focus:outline-hidden focus:ring-2 focus:ring-primary-500/30">
                                    <option value="">Choose…</option>
                                    @foreach ($select['options'] as $option)
                                        <option value="{{ $option->value }}" @selected($this->{$select['model']} === $option->value)>{{ $option->label() }}</option>
                                    @endforeach
                                </select>
                                @error($select['name'])
                                    <p id="{{ $select['id'] }}-error" class="mt-2 text-xs text-rose-300">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                        <div>
                            <label for="contact-referral-source" class="block text-xs font-medium text-glacier-300 mb-2 font-sans">How did you hear about me? <span class="text-glacier-500">(optional)</span></label>
                            <input id="contact-referral-source" type="text" name="referral_source" wire:model="referralSource" maxlength="255"
                                @error('referral_source') aria-invalid="true" aria-describedby="contact-referral-source-error" @enderror
                                class="w-full rounded-xl bg-white/5 border border-white/6 px-4 py-3 text-sm text-white placeholder-glacier-500 focus:outline-hidden focus:ring-2 focus:ring-primary-500/30">
                            @error('referral_source')
                                <p id="contact-referral-source-error" class="mt-2 text-xs text-rose-300">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div>
                        <div wire:ignore>
                            <div
                                id="cf-turnstile-contact"
                                class="cf-turnstile"
                                data-sitekey="{{ config('services.turnstyle.site_key') }}"
                                data-action="contact"
                                data-theme="dark"
                                data-size="flexible"
                                data-callback="onTurnstileSuccess"
                                data-expired-callback="onTurnstileExpired"
                                data-error-callback="onTurnstileError"
                            ></div>
                        </div>
                        @error('cfTurnstileResponse')
                            <p id="contact-turnstile-error" class="mt-2 text-xs text-rose-300">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-honeypot livewire-model="honeypotData" />
                    <button type="submit" data-track="cta" data-track-target="contact-send" class="w-full btn-primary disabled:cursor-not-allowed disabled:opacity-70" wire:loading.attr="disabled" wire:target="submit">
                        <span wire:loading.remove wire:target="submit">Send Message</span>
                        <span wire:loading wire:target="submit">Sending...</span>
                    </button>
                </form>

                @if ($bookingUrl = $this->bookingUrl())
                    <div class="mt-6 pt-6 border-t border-white/6 text-center">
                        <p class="text-sm text-glacier-400 mb-3">Prefer to talk?</p>
                        <a href="{{ $bookingUrl }}" target="_blank" rel="noopener noreferrer" class="btn-secondary w-full">
                            <i class="fa-solid fa-calendar mr-2" aria-hidden="true"></i>
                            Book a 20-minute call
                            <span class="sr-only">(opens in a new tab)</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

@script
<script>
    window.onTurnstileSuccess = function (token) {
        $wire.cfTurnstileResponse = token;
    };
    window.onTurnstileExpired = function () {
        $wire.cfTurnstileResponse = '';
    };
    window.onTurnstileError = function () {
        $wire.cfTurnstileResponse = '';
    };

    $wire.on('turnstile-reset', () => {
        if (typeof turnstile !== 'undefined') {
            turnstile.reset('#cf-turnstile-contact');
        }
    });
</script>
@endscript
