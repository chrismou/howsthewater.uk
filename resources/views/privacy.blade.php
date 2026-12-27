@php
    $lastUpdated = \Illuminate\Support\Carbon::parse(config('app.pages_updated.privacy'), config('app.display_timezone', 'Europe/London'));
@endphp

<x-layouts.app :breadcrumbs="[['Home', route('home')], ['Privacy', route('privacy')]]" :date-modified="$lastUpdated" title="Privacy" description="What How's the Water records about visitors, why, and for how long.">
    <article class="max-w-2xl">
        <p class="text-sm text-muted">Last updated <time datetime="{{ $lastUpdated->toDateString() }}">{{ $lastUpdated->format('j F Y') }}</time></p>
        <h1 class="font-display mt-1 text-3xl font-semibold tracking-tight">Privacy</h1>

        <div class="mt-6 grid gap-8 leading-relaxed text-ink-2">
            <section class="grid gap-3">
                <p>How's the Water is run by Chris Chrisostomou, who is responsible for the personal data described here. There are no accounts or adverts, analytics only runs if you agree to it, and nothing is sold or shared for marketing.</p>
            </section>

            <section class="grid gap-3">
                <h2 class="font-display text-lg font-semibold text-ink">What is recorded</h2>
                <ul class="grid gap-2">
                    <li class="flex gap-3"><span class="text-muted">-</span><span><strong class="font-semibold text-ink">Server logs.</strong> Like most websites, the server logs each request: your IP address, the page asked for, your browser's user agent and the time. These are used to keep the site running and secure, and are deleted after 14 days.</span></li>
                    <li class="flex gap-3"><span class="text-muted">-</span><span><strong class="font-semibold text-ink">Rate limiting.</strong> Search, RSS feeds and the API count requests per IP address for one minute, so that no single client can overload the site.</span></li>
                    <li class="flex gap-3"><span class="text-muted">-</span><span><strong class="font-semibold text-ink">Error reports.</strong> When something breaks, an error report goes to Rollbar, an error tracking service. A report can include the page address, your IP address and user agent.</span></li>
                    <li class="flex gap-3"><span class="text-muted">-</span><span><strong class="font-semibold text-ink">Analytics, only if you accept.</strong> If you accept analytics cookies, Google Analytics records which pages you visit, roughly where you are, your device and browser, and how you arrived, using cookies that identify your browser. This helps show which pages are useful. Google processes this data, including in the United States, under <a href="https://policies.google.com/privacy" rel="noopener" class="text-accent hover:underline">its privacy policy</a>. If you reject, Google Analytics never loads. You can change your choice at any time with "Cookie settings" at the bottom of every page.</span></li>
                    <li class="flex gap-3"><span class="text-muted">-</span><span><strong class="font-semibold text-ink">Your location, only if you ask.</strong> The <a href="{{ route('swimming') }}" class="text-accent hover:underline">swimming spots</a> page can list places nearest to you. If you choose "Show spots near me", your browser asks your permission and gives your location to the page, which sorts the list on your device. Your location is never sent to the site or stored.</span></li>
                    <li id="contact" class="flex gap-3"><span class="text-muted">-</span><span><strong class="font-semibold text-ink">Messages you send.</strong> The <a href="{{ route('contact') }}" class="text-accent hover:underline">contact form</a> emails your name, email address and message to the person who runs the site, so they can reply. It is sent through <a href="https://resend.com/legal/privacy-policy" rel="noopener" class="text-accent hover:underline">Resend</a>, an email service, and held on the site, encrypted, only until it has gone; one that cannot be sent is deleted after 30 days. The email is kept for as long as the conversation needs. The form counts messages per IP address for a day, so it cannot be flooded.</span></li>
                    <li class="flex gap-3"><span class="text-muted">-</span><span><strong class="font-semibold text-ink">Theme and cookie choice.</strong> Your light or dark mode choice and your analytics choice are stored in your own browser and are never sent to the site.</span></li>
                </ul>
            </section>

            <section class="grid gap-3">
                <h2 class="font-display text-lg font-semibold text-ink">Other services your browser contacts</h2>
                <p>Maps load tiles from <a href="https://osmfoundation.org/wiki/Privacy_Policy" rel="noopener" class="text-accent hover:underline">OpenStreetMap</a>. Your browser fetches these directly, so OpenStreetMap sees your IP address under its own privacy policy. Fonts are served from this site.</p>
                <p>The contact form shows a check from <a href="https://www.cloudflare.com/privacypolicy/" rel="noopener" class="text-accent hover:underline">Cloudflare Turnstile</a> that it is being filled in by a person. Your browser loads it from Cloudflare, which sees your IP address and details of your browser, and the site sends Cloudflare your IP address when it confirms the result. It loads only on that page.</p>
            </section>

            <section class="grid gap-3">
                <h2 class="font-display text-lg font-semibold text-ink">Why</h2>
                <p>Server logs, rate limiting and error reports are processed on the basis of legitimate interests: running the site, keeping it secure and fixing faults. A message you send is used to answer it, on the same basis. Analytics is based on your consent, which you can withdraw at any time. None of it is used for anything else.</p>
            </section>

            <section class="grid gap-3">
                <h2 class="font-display text-lg font-semibold text-ink">Your rights</h2>
                <p>You can ask for a copy of personal data held about you, ask for it to be deleted, or object to its use. <a href="{{ route('contact') }}" class="text-accent hover:underline">Get in touch</a>. If you are unhappy with the answer, you can complain to the <a href="https://ico.org.uk/make-a-complaint/" rel="noopener" class="text-accent hover:underline">Information Commissioner's Office</a>.</p>
            </section>

            <section class="grid gap-3">
                <h2 class="font-display text-lg font-semibold text-ink">Changes</h2>
                <p>If this changes, this page will be updated and the date at the top will change.</p>
            </section>
        </div>
    </article>
</x-layouts.app>
