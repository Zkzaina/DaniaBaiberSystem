<?php

namespace App\Messaging;

use App\Support\Settings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * The calls to Meta's Graph API (WhatsApp Cloud API) with the credentials of SET-11 (US-090). A refusal throws
 * MetaError with a reason in Arabic for E-814 and «سبب الفشل»; the token is never part of it.
 */
final class MetaClient
{
    /** What Meta's error codes mean (its «error codes» page), for the staff. */
    private const REASONS = [
        0 => 'رمز الوصول غير صالح أو انتهت صلاحيته',
        190 => 'رمز الوصول غير صالح أو انتهت صلاحيته',
        10 => 'رمز الوصول لا يملك الصلاحية المطلوبة',
        200 => 'رمز الوصول لا يملك الصلاحية على حساب واتساب',
        131005 => 'رمز الوصول لا يملك الصلاحية المطلوبة',
        130429 => 'تجاوز عدد الرسائل المسموح حالياً',
        131000 => 'خطأ مؤقت لدى Meta',
        131026 => 'الرقم غير مسجّل في واتساب أو لا يستقبل الرسالة',
        131030 => 'الرقم غير مضاف إلى أرقام التجربة لدى Meta',
        131042 => 'مشكلة في وسيلة الدفع لدى Meta',
        131048 => 'Meta قيّدت الإرسال من هذا الرقم',
        131049 => 'Meta لم تسلّم الرسالة للحفاظ على جودة الرسائل',
        131056 => 'رسائل كثيرة إلى الرقم نفسه خلال وقت قصير',
        132000 => 'عدد المتغيرات لا يطابق القالب',
        132001 => 'القالب غير موجود أو غير معتمد لدى Meta',
        132007 => 'القالب يخالف سياسة Meta',
        132015 => 'Meta أوقفت القالب مؤقتاً',
        132016 => 'Meta أوقفت القالب نهائياً',
        133010 => 'رقم الإرسال غير مسجّل لدى Meta',
    ];

    public function __construct(private string $token) {}

    public static function saved(): self
    {
        return new self((string) Settings::secret('wa_api_key'));
    }

    /** @throws MetaError */
    public function get(string $path, array $query = []): array
    {
        return $this->call(fn (PendingRequest $http) => $http->get($this->url($path), $query));
    }

    /** @throws MetaError */
    public function post(string $path, array $data): array
    {
        return $this->call(fn (PendingRequest $http) => $http->post($this->url($path), $data));
    }

    /** Every row of a paged list. @throws MetaError */
    public function all(string $path, string $fields): array
    {
        $rows = [];
        $after = null;
        do {
            $page = $this->get($path, array_filter(['fields' => $fields, 'limit' => 100, 'after' => $after]));
            array_push($rows, ...($page['data'] ?? []));
            $after = isset($page['paging']['next']) ? ($page['paging']['cursors']['after'] ?? null) : null;
        } while ($after);

        return $rows;
    }

    private function call(callable $send): array
    {
        try {
            /** @var Response $r */
            $r = $send(Http::acceptJson()->asJson()->withToken($this->token)->connectTimeout(10)->timeout(20));
        } catch (ConnectionException) {
            throw new MetaError('لم تستجب خدمة Meta');
        }
        if ($r->successful()) {
            return (array) $r->json();
        }

        $error = (array) $r->json('error');
        $code = isset($error['code']) ? (int) $error['code'] : null;
        $theirs = Str::limit((string) ($error['error_user_msg'] ?? $error['message'] ?? 'HTTP '.$r->status()), 150, '');

        throw new MetaError(($code !== null ? self::REASONS[$code] ?? null : null) ?? $theirs, $code, $theirs);
    }

    private function url(string $path): string
    {
        return 'https://graph.facebook.com/'.config('services.whatsapp.graph_version').'/'.$path;
    }
}
