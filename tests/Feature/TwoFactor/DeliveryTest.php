<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use RefactorCircus\Guardian\Domains\TwoFactor\Actions\StartOneTimeCodeEnrolmentAction;
use RefactorCircus\Guardian\Domains\TwoFactor\Channels\DefaultOneTimeCodeChannel;
use RefactorCircus\Guardian\Domains\TwoFactor\Channels\TwilioSmsTransport;
use RefactorCircus\Guardian\Domains\TwoFactor\Contracts\OneTimeCodeChannel;
use RefactorCircus\Guardian\Domains\TwoFactor\Data\OneTimeCodeMessage;
use RefactorCircus\Guardian\Domains\TwoFactor\Data\StartOneTimeCodeEnrolmentData;
use RefactorCircus\Guardian\Domains\TwoFactor\Exceptions\OneTimeCodeDeliveryException;
use RefactorCircus\Guardian\Domains\TwoFactor\Notifications\DescribedOneTimeCodeNotification;
use RefactorCircus\Guardian\Domains\TwoFactor\Notifications\OneTimeCodeNotification;
use RefactorCircus\Guardian\Domains\TwoFactor\Services\Factors;
use RefactorCircus\Guardian\Domains\TwoFactor\Support\Digits;
use RefactorCircus\Guardian\Tests\Fixtures\FakeSmsTransport;

// Criteria 30 to 32: the SMS transport, debug rerouting and fail-closed mail.

beforeEach(function (): void {
    FakeSmsTransport::$sent = [];
});

function twilio(array $settings = []): void
{
    config([
        'guardian.delivery.sms.driver' => 'twilio',
        'guardian.delivery.sms.twilio' => $settings + [
            'account_sid' => 'AC123',
            'auth_token' => 'secret-token',
            'from' => '+15005550006',
            'messaging_service_sid' => null,
            'timeout_seconds' => 7,
            'base_url' => 'https://api.twilio.com',
        ],
    ]);
}

function asProduction(): void
{
    app()->detectEnvironment(fn (): string => 'production');
}

it('draws codes of the asked length from the CSPRNG', function (): void {
    expect(Digits::random(6))->toMatch('/^\d{6}$/')
        ->and(Digits::random(8))->toMatch('/^\d{8}$/')
        ->and(Digits::matches('012345', 6))->toBeTrue()
        ->and(Digits::matches('12345a', 6))->toBeFalse()
        ->and(fn () => Digits::random(2))->toThrow(InvalidArgumentException::class);
});

it('offers SMS only once a driver is configured', function (): void {
    $channel = app(OneTimeCodeChannel::class);

    expect($channel->supports('sms'))->toBeFalse();

    twilio();

    expect(app(OneTimeCodeChannel::class)->supports('sms'))->toBeTrue()
        ->and(app(Factors::class)->available())->toContain('sms');
});

it('posts a text to Twilio\'s Messages API with basic auth, the sender and a timeout, and no SDK', function (): void {
    asProduction();
    twilio();
    Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM1'], 201)]);

    app(TwilioSmsTransport::class)->send('+447700900123', 'Hello');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://api.twilio.com/2010-04-01/Accounts/AC123/Messages.json'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('AC123:secret-token'))
        && $request['To'] === '+447700900123'
        && $request['Body'] === 'Hello'
        && $request['From'] === '+15005550006'
        && ! isset($request['MessagingServiceSid']));
});

it('sends through a Messaging Service when one is set', function (): void {
    twilio(['messaging_service_sid' => 'MG42']);
    Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM1'], 201)]);

    app(TwilioSmsTransport::class)->send('+447700900123', 'Hello');

    Http::assertSent(fn (Request $request): bool => $request['MessagingServiceSid'] === 'MG42' && ! isset($request['From']));
});

it('wraps a refusal without leaking the number or the text', function (): void {
    twilio();
    Http::fake(['api.twilio.com/*' => Http::response(['code' => 21211, 'message' => 'Invalid To +447700900123'], 400)]);

    try {
        app(TwilioSmsTransport::class)->send('+447700900123', 'Code 123456');
        $this->fail('No exception.');
    } catch (OneTimeCodeDeliveryException $e) {
        expect($e->getMessage())->toContain('400')->toContain('21211')
            ->not->toContain('+447700900123')
            ->not->toContain('123456');
    }
});

it('wraps a connection failure', function (): void {
    twilio();
    Http::fake(['api.twilio.com/*' => Http::failedConnection()]);

    expect(fn () => app(TwilioSmsTransport::class)->send('+447700900123', 'Hi'))
        ->toThrow(OneTimeCodeDeliveryException::class, 'could not be reached');
});

it('refuses to send without credentials or a sender', function (string $missing): void {
    twilio([$missing => null]);
    Http::fake();

    expect(fn () => app(TwilioSmsTransport::class)->send('+447700900123', 'Hi'))
        ->toThrow(OneTimeCodeDeliveryException::class, $missing === 'account_sid' || $missing === 'auth_token' ? $missing : 'from');

    Http::assertNothingSent();
})->with(['account_sid', 'auth_token', 'from']);

it('uses a host\'s own transport class, and refuses an unknown driver', function (): void {
    asProduction();
    config(['guardian.delivery.sms.driver' => FakeSmsTransport::class]);

    app(OneTimeCodeChannel::class)->send(user(), 'sms', '+447700900123', '123456');

    expect(FakeSmsTransport::$sent)->toHaveCount(1)
        ->and(FakeSmsTransport::$sent[0]['to'])->toBe('+447700900123')
        ->and(FakeSmsTransport::$sent[0]['body'])->toContain('123456');

    config(['guardian.delivery.sms.driver' => 'carrier-pigeon']);

    expect(fn () => app(OneTimeCodeChannel::class)->send(user(), 'sms', '+447700900123', '123456'))
        ->toThrow(OneTimeCodeDeliveryException::class, 'carrier-pigeon');
});

it('sends two-factor enrolment codes by SMS through the driver', function (): void {
    asProduction();
    config(['guardian.delivery.sms.driver' => FakeSmsTransport::class]);

    app(StartOneTimeCodeEnrolmentAction::class)->execute(user(), new StartOneTimeCodeEnrolmentData(type: 'sms', destination: '+447700900123'));

    expect(FakeSmsTransport::$sent)->toHaveCount(1)
        ->and(FakeSmsTransport::$sent[0]['body'])->toMatch('/\d{6}/');
});

it('reroutes every text to debug_to outside production', function (): void {
    config(['guardian.delivery.sms.driver' => FakeSmsTransport::class, 'guardian.delivery.sms.debug_to' => '+15550001111']);

    app(OneTimeCodeChannel::class)->send(user(), 'sms', '+447700900123', '123456');

    expect(FakeSmsTransport::$sent)->toHaveCount(1)
        ->and(FakeSmsTransport::$sent[0]['to'])->toBe('+15550001111');
});

it('sends no text outside production without debug_to', function (): void {
    config(['guardian.delivery.sms.driver' => FakeSmsTransport::class, 'guardian.delivery.sms.debug_to' => null]);

    app(OneTimeCodeChannel::class)->send(user(), 'sms', '+447700900123', '123456');

    expect(FakeSmsTransport::$sent)->toBe([]);
});

it('ignores debug_to in production', function (): void {
    asProduction();
    config(['guardian.delivery.sms.driver' => FakeSmsTransport::class, 'guardian.delivery.sms.debug_to' => '+15550001111']);

    app(OneTimeCodeChannel::class)->send(user(), 'sms', '+447700900123', '123456');

    expect(FakeSmsTransport::$sent[0]['to'])->toBe('+447700900123');
});

it('states the title and summary in a described text', function (): void {
    asProduction();
    config(['guardian.delivery.sms.driver' => FakeSmsTransport::class]);

    app(DefaultOneTimeCodeChannel::class)->sendDescribed(user(), 'sms', '+447700900123', '654321', new OneTimeCodeMessage('Pay invoice 42', ['Amount' => '$1,200.00', 'Payee' => 'Acme'], 10));

    expect(FakeSmsTransport::$sent[0]['body'])
        ->toContain('654321')
        ->toContain('Pay invoice 42')
        ->toContain('Amount: $1,200.00; Payee: Acme')
        ->toContain('10 min');
});

it('states the title and every summary line in a described email', function (): void {
    Notification::fake();

    app(DefaultOneTimeCodeChannel::class)->sendDescribed(user(), 'email', 'ada@example.com', '654321', new OneTimeCodeMessage('Pay invoice 42', ['Amount' => '$1,200.00', 'Payee' => 'Acme'], 10));

    Notification::assertSentOnDemand(DescribedOneTimeCodeNotification::class, function (DescribedOneTimeCodeNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool {
        $text = implode("\n", $notification->toMail($notifiable)->introLines);

        return $notifiable->routes['mail'] === 'ada@example.com'
            && str_contains($text, 'Pay invoice 42')
            && str_contains($text, 'Amount: $1,200.00')
            && str_contains($text, 'Payee: Acme')
            && str_contains($text, '654321');
    });
});

it('refuses the log and array mailers in production, failing closed', function (string $mailer): void {
    asProduction();
    Notification::fake();
    config(['mail.default' => $mailer]);

    expect(fn () => app(OneTimeCodeChannel::class)->send(user(), 'email', 'ada@example.com', '123456'))
        ->toThrow(OneTimeCodeDeliveryException::class, $mailer);

    Notification::assertNothingSent();
})->with(['log', 'array']);

it('sends through the log mailer outside production', function (): void {
    Notification::fake();
    config(['mail.default' => 'log']);

    app(OneTimeCodeChannel::class)->send(user(), 'email', 'ada@example.com', '123456');

    Notification::assertSentOnDemand(OneTimeCodeNotification::class);
});
