<x-layouts.app :breadcrumbs="[['Home', route('home')], ['Get in touch', route('contact')]]" :noindex="true" title="Message sent" description="Your message to How's the Water has been sent.">
    <article class="max-w-2xl">
        <h1 class="font-display text-3xl font-semibold tracking-tight">Message sent</h1>

        <div class="mt-4 grid gap-3 leading-relaxed text-ink-2">
            <p>Thank you. Your message is on its way, and you will get a reply by email.</p>
            <p><a href="{{ route('home') }}" class="text-accent hover:underline">Back to the home page</a></p>
        </div>
    </article>
</x-layouts.app>
