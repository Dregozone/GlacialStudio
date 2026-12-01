<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app', ['description' => 'How Glacial Studio collects, uses and protects personal data, including contact form messages and anonymous, cookie-free visit counting.'])] #[Title('Privacy Policy - Glacial Studio')] class extends Component {};

?>

<div>
    <livewire:header />

    <main id="main-content" class="min-h-screen bg-glacier-950">
        <div class="container-custom py-20 lg:py-28">
            <div class="max-w-4xl mx-auto">
                {{-- Page Header --}}
                <div class="text-center mb-14" x-data="{ shown: false }" x-intersect.once="shown = true">
                    <div
                        :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                        class="transition-all duration-700"
                    >
                        <span class="section-label">
                            <i class="fa-solid fa-shield-halved text-[10px]" aria-hidden="true"></i>
                            Legal
                        </span>
                    </div>
                    <h1
                        class="text-4xl md:text-5xl font-display font-bold text-white mb-4"
                        :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                        style="transition: all 0.7s ease; transition-delay: 100ms;"
                    >
                        Privacy <span class="gradient-text">Policy</span>
                    </h1>
                    <p
                        class="text-glacier-400"
                        :class="shown ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'"
                        style="transition: all 0.7s ease; transition-delay: 200ms;"
                    >
                        Last updated: {{ \Illuminate\Support\Carbon::parse(config('legal.privacy_updated'))->format('j F Y') }}
                    </p>
                </div>

                {{-- Content --}}
                <div class="glass-card p-8 md:p-12 space-y-10">

                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">Introduction</h2>
                        <p class="text-glacier-400 leading-relaxed mb-4">
                            Glacial Studio ("I", "me" or "Glacial Studio") is a one-person web development studio based
                            in the United Kingdom, and is the controller of the personal data described here. This policy
                            explains what this website collects, why, who it is shared with and how long it is kept.
                        </p>
                        <p class="text-glacier-400 leading-relaxed">
                            The site is deliberately light on data: there are no accounts, no newsletter, no advertising
                            and no analytics cookies.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">Information I Collect</h2>

                        <h3 class="text-lg font-semibold text-glacier-200 mb-3 font-sans">When you use the contact form</h3>
                        <ul class="list-disc list-inside text-glacier-400 space-y-2 mb-6 marker:text-primary-500/50">
                            <li>Your name, email address and message</li>
                            <li>Your IP address, which is passed to Cloudflare Turnstile to check that the message comes
                                from a person, and used to block repeated abuse. It is not saved with your message.</li>
                        </ul>

                        <h3 class="text-lg font-semibold text-glacier-200 mb-3 font-sans">When you email me</h3>
                        <p class="text-glacier-400 leading-relaxed mb-6">
                            Your email address and anything you choose to include in your email.
                        </p>

                        <h3 class="text-lg font-semibold text-glacier-200 mb-3 font-sans">When you browse the site</h3>
                        <p class="text-glacier-400 leading-relaxed">
                            Pages are counted anonymously, as described under "Anonymous Visit Counting" below. Like
                            any web server, the hosting provider may briefly keep standard server logs (such as IP
                            address and browser type) for security and troubleshooting.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">How I Use Your Information</h2>
                        <ul class="list-disc list-inside text-glacier-400 space-y-2 mb-6 marker:text-primary-500/50">
                            <li>To read and reply to your enquiry, and to discuss or carry out any work you ask for
                                (lawful basis: taking steps at your request before entering a contract, or legitimate
                                interests in answering enquiries)</li>
                            <li>To protect the contact form from spam and abuse (lawful basis: legitimate interests)</li>
                            <li>To understand, in aggregate, how many people visit the site and which pages and buttons
                                lead to enquiries (lawful basis: legitimate interests)</li>
                            <li>To comply with legal obligations</li>
                        </ul>
                        <p class="text-glacier-400 leading-relaxed">
                            Your information is never sold, and is not used for marketing unless you ask for it.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">Who Your Information Is Shared With</h2>
                        <p class="text-glacier-400 leading-relaxed mb-4">
                            A small number of service providers process data on my behalf, only to run the site:
                        </p>
                        <ul class="list-disc list-inside text-glacier-400 space-y-2 mb-6 marker:text-primary-500/50">
                            <li><strong class="text-glacier-200">Cloudflare Turnstile</strong> checks contact form submissions for spam. See
                                <a href="https://www.cloudflare.com/privacypolicy/" target="_blank" rel="noopener noreferrer" class="text-primary-400 hover:text-primary-300 underline underline-offset-2">Cloudflare's privacy policy</a>.</li>
                            <li><strong class="text-glacier-200">Email provider:</strong> when a message arrives, a notification containing your
                                name, email address and message is sent to me through a transactional email service.</li>
                            <li><strong class="text-glacier-200">Hosting provider:</strong> the website and its database are hosted by a third-party
                                provider.</li>
                        </ul>
                        <p class="text-glacier-400 leading-relaxed">
                            Information may also be disclosed if the law requires it.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">How Long Information Is Kept</h2>
                        <ul class="list-disc list-inside text-glacier-400 space-y-2 marker:text-primary-500/50">
                            <li><strong class="text-glacier-200">Contact messages</strong> are deleted automatically
                                {{ config('legal.contact_message_retention_months') }} months after they were last
                                updated. If we go on to work together, project correspondence is kept for as long as
                                needed for the project and any legal or accounting obligations.</li>
                            <li><strong class="text-glacier-200">Individual visit and event records</strong> are deleted after
                                {{ config('visits.retention_days') }} days; only anonymous daily totals are kept.</li>
                        </ul>
                    </section>

                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">Data Security</h2>
                        <p class="text-glacier-400 leading-relaxed">
                            Appropriate technical and organisational measures are used to protect your personal
                            information, including encrypted connections (HTTPS) and restricted access to stored
                            messages. However, no method of transmission over the internet is 100% secure.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">Your Rights</h2>
                        <p class="text-glacier-400 leading-relaxed mb-4">
                            Under UK data protection law (the UK GDPR and the Data Protection Act 2018), you have the
                            following rights:
                        </p>
                        <ul class="list-disc list-inside text-glacier-400 space-y-2 mb-6 marker:text-primary-500/50">
                            <li><strong class="text-glacier-200">Access:</strong> Request a copy of the personal data held about you</li>
                            <li><strong class="text-glacier-200">Rectification:</strong> Request correction of inaccurate personal data</li>
                            <li><strong class="text-glacier-200">Erasure:</strong> Request deletion of your personal data</li>
                            <li><strong class="text-glacier-200">Restriction:</strong> Request restriction of processing of your data</li>
                            <li><strong class="text-glacier-200">Portability:</strong> Request transfer of your data to another controller</li>
                            <li><strong class="text-glacier-200">Objection:</strong> Object to processing of your personal data</li>
                        </ul>
                        <p class="text-glacier-400 leading-relaxed mb-4">
                            To exercise these rights, please get in touch using the details below.
                        </p>
                        <p class="text-glacier-400 leading-relaxed">
                            If you are unhappy with how your data has been handled, you can complain to the
                            Information Commissioner's Office (ICO):
                            <a href="https://ico.org.uk/make-a-complaint/" target="_blank" rel="noopener noreferrer" class="text-primary-400 hover:text-primary-300 underline underline-offset-2">ico.org.uk/make-a-complaint</a>.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">Cookies</h2>
                        <p class="text-glacier-400 leading-relaxed">
                            This site only uses cookies that are strictly necessary for it to work: a session cookie and
                            a security (XSRF) cookie that protects forms from cross-site request forgery. They contain no
                            personal profile, are not used for tracking or analytics, and are not shared with anyone.
                            Because they are strictly necessary, they don't need your consent.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">Anonymous Visit Counting</h2>
                        <p class="text-glacier-400 leading-relaxed mb-4">
                            I count how many people visit this website each day, without cookies and without storing
                            your IP address. When you view a page, your IP address and browser type are combined with a
                            random value that changes every day and turned into a one-way code. Only that code, the page
                            you viewed and the date are kept.
                        </p>
                        <p class="text-glacier-400 leading-relaxed mb-4">
                            In the same anonymous way, I count which buttons are clicked (for example "Start Your Project"
                            or a product's "Visit Site"), whether the contact form was started and sent, and the domain of
                            the website that linked you here (such as google.com, never the full address).
                        </p>
                        <p class="text-glacier-400 leading-relaxed">
                            The daily random value is thrown away at the end of each day, so the code can't be traced
                            back to you or used to recognise you on another day. Nothing is stored in your browser.
                            Individual visit and event records are deleted after {{ config('visits.retention_days') }}
                            days; only the daily visit totals are kept.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">Third-Party Links</h2>
                        <p class="text-glacier-400 leading-relaxed">
                            This website links to other websites, including products built by Glacial Studio and
                            social media pages. Those sites have their own privacy policies, so please review them.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">Children's Privacy</h2>
                        <p class="text-glacier-400 leading-relaxed">
                            This website is not intended for children under 13 years of age, and I do not knowingly
                            collect personal information from children under 13.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">Changes to This Privacy Policy</h2>
                        <p class="text-glacier-400 leading-relaxed">
                            This Privacy Policy may be updated from time to time. Changes are posted on this page and
                            the "Last updated" date above is changed.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-display font-semibold text-white mb-4">Contact Us</h2>
                        <p class="text-glacier-400 leading-relaxed mb-4">
                            If you have any questions about this Privacy Policy or how your data is handled, please get
                            in touch:
                        </p>
                        <div class="bg-white/3 border border-white/6 rounded-xl p-6">
                            <p class="text-white font-medium">Glacial Studio</p>
                            <p class="text-glacier-400 text-sm">Email: hello@glacialstudio.co.uk</p>
                            <p class="text-glacier-400 text-sm">Location: United Kingdom</p>
                        </div>
                    </section>

                </div>

                {{-- Back to Home --}}
                <div class="text-center mt-10">
                    <a href="{{ route('home') }}" class="btn-secondary group">
                        <i class="fa-solid fa-arrow-left mr-2 group-hover:-translate-x-1 transition-transform duration-200" aria-hidden="true"></i>
                        Back to Home
                    </a>
                </div>
            </div>
        </div>
    </main>

    <livewire:footer />
</div>
