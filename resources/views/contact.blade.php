@php
    use App\Http\Controllers\ContactController;

    $labelClass = 'block text-sm font-semibold text-ink';
    $hintClass = 'mt-1 block text-sm text-muted';
    $errorClass = 'mt-1 block text-sm font-semibold text-pill-red-text';
    $fieldClass = fn (string $name): string => 'mt-2 block w-full rounded-md border bg-surface px-3 text-base text-ink focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent '
        .($formErrors->has($name) ? 'border-pill-red-text' : 'border-line');
    $textFields = [
        ['name', 'Your name', 'text', 'name', 100, null],
        ['email', 'Your email address', 'email', 'email', 254, 'Only used to reply to you.'],
        ['about', 'Which river, beach or lake is it about? (optional)', 'text', 'off', 200, 'A name and the nearest town is enough, or paste the page\'s address.'],
    ];
@endphp

<x-layouts.app :breadcrumbs="[['Home', route('home')], ['Get in touch', route('contact')]]" page-type="ContactPage" title="Get in touch" description="Send a message about How's the Water: a mistake on a page, a place to add, using the status image or data, or anything else.">
    <article class="max-w-2xl">
        <h1 class="font-display text-3xl font-semibold tracking-tight">Get in touch</h1>

        <div class="mt-4 grid gap-3 leading-relaxed text-ink-2">
            <p>Spotted something wrong, know a place that should be here, or run a swimming club or river group? Send a message and you will get a reply by email.</p>
            <p>To report pollution, contact the Environment Agency, SEPA or Natural Resources Wales, who can act on it.</p>
        </div>

        @if ($formErrors->any())
            <div role="alert" class="mt-6 rounded-md border border-warn-line bg-warn-bg px-4 py-3 text-sm text-warn-text">
                <p class="font-semibold">Your message has not been sent yet.</p>
                <ul class="mt-1 grid gap-1">
                    @foreach ($formErrors->messages() as $field => $messages)
                        <li><a href="#{{ $field === 'turnstile' ? 'contact-turnstile' : "contact-{$field}" }}" class="underline">{{ $messages[0] }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('contact.store') }}" class="mt-6 grid gap-5" novalidate>
            <div>
                <label for="contact-reason" class="{{ $labelClass }}">What is your message about?</label>
                @if ($formErrors->has('reason'))
                    <span id="contact-reason-error" class="{{ $errorClass }}">{{ $formErrors->first('reason') }}</span>
                @endif
                <select id="contact-reason" name="reason" required class="{{ $fieldClass('reason') }} h-11" @if ($formErrors->has('reason')) aria-invalid="true" aria-describedby="contact-reason-error" @endif>
                    <option value="" @selected($values['reason'] === '')>Choose one</option>
                    @foreach ($reasons as $reason)
                        <option value="{{ $reason->value }}" @selected($values['reason'] === $reason->value)>{{ $reason->label() }}</option>
                    @endforeach
                </select>
            </div>

            @foreach ($textFields as [$name, $label, $type, $autocomplete, $maxLength, $hint])
                @php
                    $describedBy = trim(($hint ? "contact-{$name}-hint " : '').($formErrors->has($name) ? "contact-{$name}-error" : ''));
                @endphp
                <div>
                    <label for="contact-{{ $name }}" class="{{ $labelClass }}">{{ $label }}</label>
                    @if ($hint)
                        <span id="contact-{{ $name }}-hint" class="{{ $hintClass }}">{{ $hint }}</span>
                    @endif
                    @if ($formErrors->has($name))
                        <span id="contact-{{ $name }}-error" class="{{ $errorClass }}">{{ $formErrors->first($name) }}</span>
                    @endif
                    <input id="contact-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $values[$name] }}" autocomplete="{{ $autocomplete }}" maxlength="{{ $maxLength }}" class="{{ $fieldClass($name) }} h-11"
                           @if ($name !== 'about') required @endif @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif @if ($formErrors->has($name)) aria-invalid="true" @endif>
                </div>
            @endforeach

            <div>
                <label for="contact-message" class="{{ $labelClass }}">Your message</label>
                @if ($formErrors->has('message'))
                    <span id="contact-message-error" class="{{ $errorClass }}">{{ $formErrors->first('message') }}</span>
                @endif
                <textarea id="contact-message" name="message" rows="7" maxlength="5000" required class="{{ $fieldClass('message') }} py-2" @if ($formErrors->has('message')) aria-invalid="true" aria-describedby="contact-message-error" @endif>{{ $values['message'] }}</textarea>
            </div>

            {{-- Left empty by people, who never see it; bots that fill in every field give themselves away. --}}
            <div class="hidden" aria-hidden="true">
                <label>Leave this empty <input type="text" name="{{ ContactController::HONEYPOT }}" tabindex="-1" autocomplete="off"></label>
            </div>

            @if ($turnstileSiteKey)
                <div id="contact-turnstile">
                    <noscript><p class="{{ $hintClass }} mb-2">This form needs JavaScript for its check that you are not a robot. Without it, <a href="https://github.com/chrismou/howsthewater.uk/issues" rel="noopener" class="text-accent hover:underline">report a mistake on GitHub</a> instead.</p></noscript>
                    @if ($formErrors->has('turnstile'))
                        <span role="alert" class="{{ $errorClass }} mb-2">{{ $formErrors->first('turnstile') }}</span>
                    @endif
                    <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-action="{{ ContactController::TURNSTILE_ACTION }}" data-size="flexible" data-theme="light"></div>
                    {{-- Match the widget to the site's own light or dark choice, which Turnstile's "auto" cannot see. --}}
                    <script>document.currentScript.previousElementSibling.dataset.theme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';</script>
                    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                </div>
            @endif

            <div>
                <button type="submit" class="inline-flex h-11 items-center rounded-md bg-accent px-5 text-sm font-semibold text-surface hover:bg-accent-strong">Send message</button>
            </div>
        </form>

        <p class="mt-6 text-sm text-muted">Your message is emailed to the person who runs the site and is not kept on the site. The <a href="{{ route('privacy') }}#contact" class="text-accent hover:underline">privacy page</a> says more.</p>
    </article>
</x-layouts.app>
