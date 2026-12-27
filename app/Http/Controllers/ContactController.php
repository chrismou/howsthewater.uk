<?php

namespace App\Http\Controllers;

use App\Actions\SendContactMessage;
use App\Enums\ContactReason;
use App\Services\Cloudflare\Turnstile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * The contact form: a reason from a fixed list, name, email, an optional place it is about and the message, checked
 * by Cloudflare Turnstile and emailed to the site's contact address. Nothing is stored, and the site keeps no
 * sessions, so the form page is the same for everyone (and cached like any page) and a refused message is answered
 * with the form itself, filled in as it was sent, rather than a redirect.
 */
class ContactController extends Controller
{
    /**
     * A field bots fill in and people never see; a message that fills it is dropped as if it had been sent.
     */
    public const string HONEYPOT = 'company_website';

    /**
     * The Turnstile action the widget on this form names, checked against the token.
     */
    public const string TURNSTILE_ACTION = 'contact';

    private const array FIELDS = ['reason', 'name', 'email', 'about', 'message'];

    public function create(): View
    {
        return view('contact', $this->formData());
    }

    public function sent(): View
    {
        return view('contact-sent');
    }

    public function store(Request $request, Turnstile $turnstile, SendContactMessage $sendContactMessage): Response|RedirectResponse
    {
        $validator = Validator::make($request->only(self::FIELDS), [
            'reason' => ['required', Rule::enum(ContactReason::class)],
            'name' => ['required', 'string', 'max:100', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'string', 'max:254', 'email:rfc,filter'],
            'about' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ], [
            'reason.required' => 'Choose what your message is about.',
            'reason.enum' => 'Choose what your message is about.',
            'name.required' => 'Enter your name.',
            'name.string' => 'Enter your name.',
            'name.not_regex' => 'Enter your name on one line.',
            'name.max' => 'Your name needs to be 100 characters or fewer.',
            'email.required' => 'Enter your email address, so we can reply.',
            'email.email' => 'Enter an email address in the right format.',
            'email.string' => 'Enter an email address in the right format.',
            'email.max' => 'Enter an email address in the right format.',
            'about.string' => 'Enter the place as text.',
            'about.max' => 'The place needs to be 200 characters or fewer.',
            'message.required' => 'Enter your message.',
            'message.string' => 'Enter your message.',
            'message.min' => 'Your message needs to be at least 10 characters.',
            'message.max' => 'Your message needs to be 5,000 characters or fewer.',
        ]);

        if ($validator->fails()) {
            return $this->refused($request, $validator->errors());
        }

        if (filled($request->input(self::HONEYPOT))) {
            return redirect()->route('contact.sent', status: 303);
        }

        if (! $turnstile->passes(is_string($token = $request->input(Turnstile::FIELD)) ? $token : null, self::TURNSTILE_ACTION, $request->ip())) {
            return $this->refused($request, new MessageBag(['turnstile' => 'We could not confirm you are not a robot. Try again, and if it keeps happening, wait a minute first.']));
        }

        $details = $validator->validated();

        try {
            $sendContactMessage->handle(
                ContactReason::from($details['reason']),
                $details['name'],
                $details['email'],
                $details['message'],
                filled($details['about'] ?? null) ? $details['about'] : null,
            );
        } catch (Throwable $exception) {
            report($exception);

            return $this->refused($request, new MessageBag(['message' => 'Your message could not be sent just now. Please try again in a few minutes.']), 503);
        }

        return redirect()->route('contact.sent', status: 303);
    }

    /**
     * The answer to a client that has sent too many messages (the `contact` rate limiter), with its Retry-After.
     *
     * @param  array<string, int|string>  $headers
     */
    public function tooMany(Request $request, array $headers = []): Response
    {
        return $this->refused($request, new MessageBag(['message' => 'Too many messages have been sent from here. Wait a while and try again.']), 429)->withHeaders($headers);
    }

    /**
     * The form again, with what was typed and what is wrong with it. Never cached, as it holds the visitor's words.
     */
    private function refused(Request $request, MessageBag $errors, int $status = 422): Response
    {
        $values = array_map(fn (mixed $value): string => is_string($value) ? $value : '', $request->only(self::FIELDS));

        return response()->view('contact', $this->formData($values, $errors), $status, ['Cache-Control' => 'no-store']);
    }

    /**
     * @param  array<string, string>  $values
     * @return array{reasons: list<ContactReason>, values: array<string, string>, formErrors: MessageBag, turnstileSiteKey: ?string}
     */
    private function formData(array $values = [], ?MessageBag $errors = null): array
    {
        return [
            'reasons' => ContactReason::cases(),
            'values' => $values + array_fill_keys(self::FIELDS, ''),
            'formErrors' => $errors ?? new MessageBag(),
            'turnstileSiteKey' => Turnstile::siteKey(),
        ];
    }
}
