<?php

use App\Enums\PageEventName;
use App\Models\ContactMessage;
use App\Models\PageEvent;
use App\Services\TurnstileVerifier;
use App\Support\ContactInputSanitizer;
use Livewire\Component;
use Spatie\Honeypot\Exceptions\SpamException;
use Spatie\Honeypot\Http\Livewire\Concerns\HoneypotData;
use Spatie\Honeypot\SpamProtection;

new class extends Component {
    public string $name = '';

    public string $email = '';

    public string $message = '';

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
        $this->honeypotData = new HoneypotData();
    }

    public function submit(): void
    {
        try {
            app(SpamProtection::class)->check($this->honeypotData->toArray());
        } catch (SpamException) {
            $this->reset(['name', 'email', 'message']);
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

        [
            'name' => $this->name,
            'email' => $this->email,
            'message' => $this->message,
        ] = app(ContactInputSanitizer::class)->sanitize($this->name, $this->email, $this->message);

        $validated = $this->validate();

        ContactMessage::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'message' => $validated['message'],
        ]);

        PageEvent::record(request(), PageEventName::FormSubmit, 'contact', '/');

        $this->reset(['name', 'email', 'message', 'cfTurnstileResponse']);
        $this->honeypotData = new HoneypotData();
        $this->successMessage = 'Message sent successfully!';
        $this->dispatch('turnstile-reset');
    }

    /**
     * @return array{name: list<string>, email: list<string>, message: list<string>}
     */
    protected function rules(): array
    {
        return ContactInputSanitizer::rules();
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
        <div
            class="max-w-2xl mx-auto mb-12"
            :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
            style="transition: all 0.7s ease; transition-delay: 300ms;"
        >
            <div class="bg-amber-500/10 border border-amber-500/20 rounded-2xl p-6 text-center backdrop-blur-xs" role="status">
                <div class="flex items-center justify-center mb-4">
                    <div class="w-11 h-11 bg-amber-500/20 rounded-xl flex items-center justify-center mr-3">
                        <i class="fa-solid fa-clock text-amber-400" aria-hidden="true"></i>
                    </div>
                    <h3 class="text-lg font-display font-semibold text-amber-300">Currently Unavailable</h3>
                </div>
                <p class="text-amber-300/80 leading-relaxed text-sm">
                    I am not currently taking on any new projects.
                    
                    <br />
                    <br />
                    
                    Please check back later or follow Glacial Studio on Facebook for updates.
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
                        While I'm not taking new projects right now, feel free to reach out for future opportunities or general enquiries.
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
                    Send a Message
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
