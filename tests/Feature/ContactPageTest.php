<?php

use App\Enums\ContactReason;
use App\Http\Controllers\ContactController;
use App\Models\Region;
use App\Notifications\ContactMessageNotification;
use App\Services\Cloudflare\Turnstile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    config(['mail.contact_to' => 'inbox@example.test', 'services.turnstile.site_key' => null, 'services.turnstile.secret_key' => null]);
    Notification::fake();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function contactMessage(array $overrides = []): array
{
    return $overrides + [
        'reason' => ContactReason::Mistake->value,
        'name' => 'Sam Swimmer',
        'email' => 'sam@example.test',
        'about' => 'Ilkley, River Wharfe',
        'message' => 'The gauge on this page looks wrong today.',
    ];
}

it('shows the form ahead of region slugs, the same for everyone, and links it from the footer and the sitemap', function () {
    Region::factory()->create(['name' => 'Yorkshire', 'slug' => 'yorkshire']);

    $response = $this->get('/contact')->assertOk()
        ->assertSee('Get in touch')
        ->assertSee('action="'.route('contact.store').'"', false)
        ->assertSee(ContactReason::NewPlace->label())
        ->assertSee('Which river, beach or lake is it about? (optional)')
        ->assertDontSee('_token')
        ->assertDontSee('cf-turnstile');

    expect($response->headers->get('Cache-Control'))->toContain('public')->toContain('s-maxage=300')
        ->and($response->headers->getCookies())->toBeEmpty()
        ->and(Region::RESERVED_SLUGS)->toContain('contact');

    $this->get(route('home'))->assertSee('href="'.route('contact').'"', false)->assertDontSee('mou.me/contact');
    $this->get(route('sitemap'))->assertSee('<loc>'.route('contact').'</loc>', false)->assertDontSee(route('contact.sent'));
});

it('emails the message to the configured address with the sender as the reply-to, then shows the sent page', function () {
    $this->post(route('contact.store'), contactMessage())->assertRedirect(route('contact.sent'))->assertStatus(303);

    Notification::assertSentOnDemand(ContactMessageNotification::class, function (ContactMessageNotification $notification, array $channels, AnonymousNotifiable $notifiable) {
        $mail = $notification->toMail($notifiable);

        return $notifiable->routes['mail'] === 'inbox@example.test'
            && $notification->reason === ContactReason::Mistake
            && $notification->about === 'Ilkley, River Wharfe'
            && $mail->replyTo === [['sam@example.test', 'Sam Swimmer']]
            && $mail->subject === ContactMessageNotification::SUBJECT.': '.ContactReason::Mistake->label();
    });

    $this->get(route('contact.sent'))->assertOk()->assertSee('Message sent')->assertSee('<meta name="robots" content="noindex">', false);
    $this->assertDatabaseCount('sessions', 0);
});

it('sends a message that names no place', function () {
    $this->post(route('contact.store'), contactMessage(['about' => '']))->assertRedirect(route('contact.sent'));

    Notification::assertSentOnDemand(ContactMessageNotification::class, fn (ContactMessageNotification $notification) => $notification->about === null);
});

it('shows what a visitor typed exactly as typed in both parts of the email, never as formatting or a link', function () {
    $typed = "The gauge (at Ilkley) reads level > 2m & snake_case *star*\n\n  # Second <b>line</b> [x](http://evil.test)";
    $mail = (new ContactMessageNotification(ContactReason::Other, 'Sam <script>', 'sam@example.test', $typed, 'Ilkley & Otley'))->toMail(new AnonymousNotifiable());

    $html = view($mail->view[0], $mail->viewData)->render();
    $text = view($mail->view[1], $mail->viewData)->render();

    expect($html)->toContain('level &gt; 2m &amp; snake_case *star*')
        ->toContain("\n\n  # Second &lt;b&gt;line&lt;/b&gt; [x](http://evil.test)")
        ->toContain('Sam &lt;script&gt;')
        ->toContain('Ilkley &amp; Otley')
        ->not->toContain('<a ')->not->toContain('<b>line')->not->toContain('\\');
    expect($text)->toContain($typed)->toContain('From: Sam <script> (sam@example.test)')->toContain('About: Ilkley & Otley');
});

it('sets no cookie on any answer to a message', function (array $overrides, int $status) {
    $response = $this->post(route('contact.store'), contactMessage($overrides))->assertStatus($status);

    expect($response->headers->getCookies())->toBeEmpty();
})->with([
    'sent' => [[], 303],
    'refused' => [['email' => ''], 422],
]);

it('keeps the form\'s fields out of error reports', function () {
    expect(config('logging.channels.rollbar.scrub_fields'))
        ->toContain('reason', 'name', 'email', 'about', 'message', ContactController::HONEYPOT, Turnstile::FIELD, 'password');
});

it('answers a message with something missing with the form as it was typed, uncached, and sends nothing', function (array $overrides, string $error) {
    $response = $this->post(route('contact.store'), contactMessage($overrides))->assertStatus(422)
        ->assertSee('Your message has not been sent yet.')
        ->assertSee($error)
        ->assertSee('value="Sam Swimmer"', false);

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    Notification::assertNothingSent();
})->with([
    'no reason' => [['reason' => ''], 'Choose what your message is about.'],
    'a made-up reason' => [['reason' => 'spam'], 'Choose what your message is about.'],
    'no email' => [['email' => ''], 'Enter your email address, so we can reply.'],
    'a bad email' => [['email' => 'sam at example'], 'Enter an email address in the right format.'],
    'no message' => [['message' => ''], 'Enter your message.'],
    'a short message' => [['message' => 'Hi'], 'Your message needs to be at least 10 characters.'],
    'a place that is too long' => [['about' => str_repeat('a', 201)], 'The place needs to be 200 characters or fewer.'],
    'a message that is not text' => [['message' => ['a']], 'Enter your message.'],
]);

it('refuses a name with a line break, which could add email headers', function () {
    $this->post(route('contact.store'), contactMessage(['name' => "Sam\r\nBcc: other@example.test"]))->assertStatus(422)->assertSee('Enter your name on one line.');

    Notification::assertNothingSent();
});

it('drops a message that fills the hidden field as if it had been sent', function () {
    $this->post(route('contact.store'), contactMessage([ContactController::HONEYPOT => 'https://spam.test']))->assertRedirect(route('contact.sent'));

    Notification::assertNothingSent();
});

it('queues the email with the visitor\'s details encrypted, and the queue worker sends it', function () {
    Notification::swap(new ChannelManager(app()));
    config(['queue.default' => 'database']);

    $this->post(route('contact.store'), contactMessage())->assertRedirect(route('contact.sent'));

    $sentEmails = app('mailer')->getSymfonyTransport()->messages();
    $payload = DB::table('jobs')->sole()->payload;

    expect($sentEmails)->toBeEmpty()
        ->and($payload)->not->toContain('Sam Swimmer')->not->toContain('sam@example.test')->not->toContain('The gauge on this page')->not->toContain('inbox@example.test')
        ->and(json_decode($payload, true)['maxTries'])->toBe(4);

    $this->artisan('queue:work', ['--once' => true, '--tries' => 1])->assertSuccessful();

    expect($sentEmails)->toHaveCount(1)
        ->and($sentEmails->first()->toString())->toContain('To: inbox@example.test')->toContain('Reply-To: Sam Swimmer <sam@example.test>')->toContain('The gauge on this page looks wrong today.');
    $this->assertDatabaseCount('jobs', 0);
});

it('says so and reports it when the message cannot be sent', function () {
    config(['mail.contact_to' => null]);

    $this->post(route('contact.store'), contactMessage())->assertStatus(503)
        ->assertSee('Your message could not be sent just now.')
        ->assertSee('The gauge on this page looks wrong today.');

    Notification::assertNothingSent();
});

it('refuses to send in production through a mailer that cannot send', function (string $mailer) {
    app()->detectEnvironment(fn () => 'production');
    config(['mail.default' => $mailer, 'resend.api_key' => null, 'services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key', 'app.url' => 'https://howsthewater.test']);
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'action' => 'contact', 'hostname' => 'howsthewater.test'])]);

    $this->post(route('contact.store'), contactMessage([Turnstile::FIELD => 'a-token']))->assertStatus(503)->assertSee('Your message could not be sent just now.');

    Notification::assertNothingSent();
})->with([
    'one that only writes to the log' => ['log'],
    'one that drops messages' => ['array'],
    'Resend without its key' => ['resend'],
]);

it('leaves the Resend package\'s webhook route off', function () {
    expect(Route::has('resend.webhook'))->toBeFalse();
});

it('refuses every message in production while a Turnstile key is missing, and says so in the log', function (?string $siteKey, ?string $secretKey) {
    app()->detectEnvironment(fn () => 'production');
    config(['services.turnstile.site_key' => $siteKey, 'services.turnstile.secret_key' => $secretKey]);
    Log::spy();
    Http::fake();

    $this->post(route('contact.store'), contactMessage())->assertStatus(422)->assertSee('We could not confirm you are not a robot.');

    Log::shouldHaveReceived('error')->withArgs(fn (string $message) => str_contains($message, 'Turnstile keys are missing'))->once();
    Http::assertNothingSent();
    Notification::assertNothingSent();
})->with([
    'no keys' => [null, null],
    'only the site key' => ['site-key', null],
    'only the secret key' => [null, 'secret-key'],
]);

it('reports a secret key Cloudflare rejects, which would refuse every visitor', function () {
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'wrong']);
    Log::spy();
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false, 'error-codes' => ['invalid-input-secret']])]);

    $this->post(route('contact.store'), contactMessage([Turnstile::FIELD => 'a-token']))->assertStatus(422);

    Log::shouldHaveReceived('error')->withArgs(fn (string $message) => str_contains($message, 'rejected the secret key'))->once();
});

it('sends no request for a token too long to be one', function () {
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key']);
    Http::fake();

    $this->post(route('contact.store'), contactMessage([Turnstile::FIELD => str_repeat('a', Turnstile::MAX_TOKEN_LENGTH + 1)]))->assertStatus(422);

    Http::assertNothingSent();
});

it('accepts a token solved on a host named in the setting', function () {
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key', 'services.turnstile.hostnames' => 'howsthewater.uk, www.howsthewater.uk']);
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'action' => 'contact', 'hostname' => 'www.howsthewater.uk'])]);

    $this->post(route('contact.store'), contactMessage([Turnstile::FIELD => 'a-token']))->assertRedirect(route('contact.sent'));

    Http::assertSent(fn ($request) => $request['remoteip'] === '127.0.0.1');
});

it('shows the Turnstile widget and refuses a message without a token once keys are set', function () {
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key']);
    Http::fake();

    $this->get(route('contact'))->assertSee('class="cf-turnstile" data-sitekey="site-key" data-action="contact"', false)->assertSee('challenges.cloudflare.com/turnstile/v0/api.js');
    $this->post(route('contact.store'), contactMessage())->assertStatus(422)->assertSee('We could not confirm you are not a robot.');

    Http::assertNothingSent();
    Notification::assertNothingSent();
});

it('sends only when Cloudflare accepts the token for this form and this site', function (array $answer, bool $sends) {
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key', 'app.url' => 'https://howsthewater.test']);
    Http::fake(['challenges.cloudflare.com/*' => Http::response($answer)]);

    $response = $this->post(route('contact.store'), contactMessage([Turnstile::FIELD => 'a-token']));

    Http::assertSent(fn ($request) => $request['secret'] === 'secret-key' && $request['response'] === 'a-token');
    $sends ? $response->assertRedirect(route('contact.sent')) : $response->assertStatus(422);
    Notification::assertCount($sends ? 1 : 0);
})->with([
    'accepted' => [['success' => true, 'action' => 'contact', 'hostname' => 'howsthewater.test'], true],
    'rejected' => [['success' => false, 'error-codes' => ['invalid-input-response']], false],
    'solved for another form' => [['success' => true, 'action' => 'login', 'hostname' => 'howsthewater.test'], false],
    'solved on another site' => [['success' => true, 'action' => 'contact', 'hostname' => 'elsewhere.test'], false],
]);

it('refuses a message when Cloudflare cannot be reached', function () {
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key']);
    Http::fake(['challenges.cloudflare.com/*' => Http::response('', 500)]);

    $this->post(route('contact.store'), contactMessage([Turnstile::FIELD => 'a-token']))->assertStatus(422);

    Notification::assertNothingSent();
});

it('answers the seventh sent message in ten minutes with the form and when to try again', function () {
    foreach (range(1, 6) as $attempt) {
        $this->post(route('contact.store'), contactMessage())->assertRedirect(route('contact.sent'));
    }

    $response = $this->post(route('contact.store'), contactMessage())->assertStatus(429)
        ->assertSee('Too many messages have been sent from here.')
        ->assertSee('The gauge on this page looks wrong today.');

    expect($response->headers->get('Retry-After'))->not->toBeNull()
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
    Notification::assertCount(6);
});

it('does not count refused attempts against the messages someone may send', function () {
    foreach (range(1, 8) as $attempt) {
        $this->post(route('contact.store'), contactMessage(['email' => 'not an address']))->assertStatus(422);
    }

    $this->post(route('contact.store'), contactMessage())->assertRedirect(route('contact.sent'));
});

it('still stops a flood of refused attempts', function () {
    foreach (range(1, 30) as $attempt) {
        $this->post(route('contact.store'), contactMessage(['email' => '']))->assertStatus(422);
    }

    $this->post(route('contact.store'), contactMessage())->assertStatus(429);
    Notification::assertNothingSent();
});

it('allows twenty sent messages a day from one address', function () {
    foreach (range(1, 20) as $attempt) {
        $this->post(route('contact.store'), contactMessage())->assertRedirect(route('contact.sent'));

        if ($attempt % 6 === 0) {
            $this->travel(11)->minutes();
        }
    }

    $this->travel(11)->minutes();
    $this->post(route('contact.store'), contactMessage())->assertStatus(429);
    Notification::assertCount(20);
});
