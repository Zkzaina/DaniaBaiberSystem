<?php

/*
 * US-003 · the «browser» driver of «إشعارات المتصفح» (A-97): the encryption against the example of RFC 8291, the signature,
 * and what the job does with each answer. No test calls a real push service (Http::fake).
 * Manual QA: the notice as the phone and the computer show it.
 */

use App\Contracts\WebPush;
use App\Enums\Role;
use App\Jobs\SendPush;
use App\Messaging\BrowserWebPush;
use App\Messaging\LogWebPush;
use App\Models\Notification;
use App\Models\PushSubscription;
use App\Models\User;
use App\Support\Notices;
use App\Support\PushCrypto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

const PUSH_ADDRESS = 'https://fcm.googleapis.com/fcm/send/abc';

beforeEach(function () {
    [$public, $secret] = PushCrypto::newPair();
    config(['services.push' => ['driver' => 'browser', 'public_key' => PushCrypto::encode($public), 'private_key' => PushCrypto::encode($secret), 'subject' => 'https://dania.example']]);
    [$this->browser, $this->browserSecret] = PushCrypto::newPair();
    $this->auth = random_bytes(16);
    $this->user = User::factory()->role(Role::EM)->create();
    $this->device = PushSubscription::create([
        'user_id' => $this->user->id, 'device' => '11111111-1111-4111-8111-111111111111', 'endpoint' => PUSH_ADDRESS,
        'p256dh' => PushCrypto::encode($this->browser), 'auth' => PushCrypto::encode($this->auth),
    ]);
    $this->notice = Notification::create(['user_id' => $this->user->id, 'code' => 'N-14', 'text' => 'أغراض الحجز جاهزة', 'link' => '/bookings/7?tab=team']);
    Http::preventStrayRequests();
});

function sendPush(): void
{
    (new SendPush(test()->device->id, test()->notice->id))->handle();
}

/** Reads a body as the browser does (RFC 8291), with its secret. */
function openPush(string $body): string
{
    $server = substr($body, 21, 65);
    $pem = "-----BEGIN EC PRIVATE KEY-----\n".chunk_split(base64_encode(hex2bin('30770201010420').test()->browserSecret.hex2bin('a00a06082a8648ce3d030107a144034200').test()->browser), 64, "\n").'-----END EC PRIVATE KEY-----';
    $ikm = hash_hkdf('sha256', openssl_pkey_derive(PushCrypto::publicKey($server), $pem), 32, "WebPush: info\0".test()->browser.$server, test()->auth);
    $salt = substr($body, 0, 16);

    return rtrim((string) openssl_decrypt(substr($body, 86, -16), 'aes-128-gcm', hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt),
        OPENSSL_RAW_DATA, hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt), substr($body, -16)), "\2");
}

it('US-003 the encryption gives the published example of RFC 8291, byte for byte', function () {
    $body = PushCrypto::encrypt('When I grow up, I want to be a watermelon',
        'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4', 'BTBZMqHH6r4Tts7J_aSIgg',
        [PushCrypto::decode('BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8'), PushCrypto::decode('yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw')],
        PushCrypto::decode('DGv6ra1nlYgDCS1FRnbzlw'));

    expect(PushCrypto::encode($body))->toBe('DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A_yl95bQpu6cVPTpK4Mqgkf1CXztLVBSt2Ks3oZwbuwXPXLWyouBWLVWGNWQexSgSxsj_Qulcy4a-fN');
});

it('US-003 the signature is one the push service can check, for that service only', function () {
    $public = config('services.push.public_key');
    foreach (range(1, 20) as $n) {   // a number of the signature is shorter now and then
        $heading = PushCrypto::authorization(PUSH_ADDRESS, $public, config('services.push.private_key'), 'https://dania.example');
        expect(preg_match('/^vapid t=([\w-]+\.[\w-]+)\.([\w-]{86}), k=(.+)$/', $heading, $m))->toBe(1)->and($m[3])->toBe($public);
        $number = function (string $n): string {
            $n = ltrim($n, "\0");
            $n = ord($n[0]) > 127 ? "\0".$n : $n;

            return "\2".chr(strlen($n)).$n;
        };
        $raw = PushCrypto::decode($m[2]);
        $der = $number(substr($raw, 0, 32)).$number(substr($raw, 32));
        expect(openssl_verify($m[1], "\x30".chr(strlen($der)).$der, PushCrypto::publicKey(PushCrypto::decode($public)), OPENSSL_ALGO_SHA256))->toBe(1);
    }
    $claims = json_decode(PushCrypto::decode(explode('.', $m[1])[1]), true);
    expect($claims['aud'])->toBe('https://fcm.googleapis.com')->and($claims['sub'])->toBe('https://dania.example')
        ->and($claims['exp'])->toBeGreaterThan(time())->toBeLessThanOrEqual(time() + 86400);
});

it('US-003 the job sends the text and its address, readable only by that browser', function () {
    Http::fake([PUSH_ADDRESS => Http::response('', 201)]);
    sendPush();

    Http::assertSent(function (Request $r) {
        expect(json_decode(openPush($r->body()), true))->toBe(['id' => $this->notice->id, 'body' => 'أغراض الحجز جاهزة', 'url' => '/bookings/7?tab=team'])
            ->and($r->body())->not->toContain('أغراض');

        return $r->hasHeader('Content-Encoding', 'aes128gcm') && $r->hasHeader('TTL');
    });
    expect(PushSubscription::count())->toBe(1);
});

it('US-003 a browser the service no longer knows is forgotten', function (int $status) {
    Http::fake([PUSH_ADDRESS => Http::response('', $status)]);
    sendPush();
    expect(PushSubscription::count())->toBe(0);
})->with([404, 410]);

it('US-003 a busy service is tried again, and the browser stays', function (int $status) {
    Http::fake([PUSH_ADDRESS => Http::response('', $status)]);
    expect(fn () => sendPush())->toThrow(RequestException::class)->and(PushSubscription::count())->toBe(1);
})->with([429, 503]);

it('US-003 nothing is sent for a notice already read, a browser that changed hands, or an unknown service', function () {
    Http::fake();
    $this->device->update(['endpoint' => 'https://intranet.example/x']);
    sendPush();
    $this->device->update(['endpoint' => PUSH_ADDRESS, 'user_id' => User::factory()->create()->id]);
    sendPush();
    $this->device->update(['user_id' => $this->user->id]);
    $this->notice->update(['read_at' => now()]);
    sendPush();
    Http::assertNothingSent();
});

it('US-003 PUSH_DRIVER chooses the driver; a notice is queued only when its transaction is kept', function () {
    expect(app(WebPush::class))->toBeInstanceOf(BrowserWebPush::class);
    Queue::fake();
    $vars = ['رقم_الحجز' => 'DB-2026-0001', 'التاريخ' => '26/12/2026', 'العدد' => 3];
    Notices::send($this->user, 'N-14', $vars, '/bookings/1');
    Queue::assertPushed(SendPush::class, fn (SendPush $job) => $job->deviceId === $this->device->id && $job->afterCommit === true);

    config(['services.push.driver' => 'log']);
    expect(app(WebPush::class))->toBeInstanceOf(LogWebPush::class);
});
