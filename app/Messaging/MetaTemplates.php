<?php

namespace App\Messaging;

use App\Models\MessageTemplate;
use App\Support\MessageTemplates;
use App\Support\Settings;

/**
 * The texts of SET-05 as templates at Meta (US-090, BR-125).
 *
 * One text of SET-05 can need several templates there: N-05 and N-06 have two texts each, and a text with
 * «لون اللباس» needs one without that sentence (a value at Meta cannot be empty). The name of a template carries a
 * mark of its text, so a new text is a new template: the approved one keeps being sent while the new one waits (AC-5).
 * Values with only spaces between them become one value, because Meta limits how many a short text may have.
 * N-31 is an «authentication» template: Meta writes its text itself and only takes the code.
 */
final class MetaTemplates
{
    public const LANGUAGE = 'ar';

    private const CODE_NAME = 'dania_n_31_code';

    private const EMPTY = '—';

    /** Whether messages go to Meta: the driver of .env. A development machine keeps «log» and sends nothing. */
    public static function on(): bool
    {
        return config('services.whatsapp.driver') === 'meta';
    }

    /**
     * Whether the screens say «واتساب غير مربوط» on top (Zeina, 31-12-2026): with «log» nothing reaches anyone, so the staff
     * must reach the customer and the team themselves. The line goes by itself once messages go to Meta.
     */
    public static function notice(): bool
    {
        return ! self::on() && config('services.whatsapp.notice');
    }

    /**
     * A message ready for Meta: its template, the values in order, and the exact text the recipient reads.
     *
     * @return array{name: string, auth: bool, params: list<string>, text: string}
     */
    public static function message(string $code, ?string $key, string $text, array $vars): array
    {
        if ($code === 'N-31') {
            return ['name' => self::CODE_NAME, 'auth' => true, 'params' => [(string) $vars['الرمز']], 'text' => MessageTemplates::fill($text, $vars)];
        }

        if (isset($vars['اللون'])) {
            $vars['اللون'] = rtrim((string) $vars['اللون'], '.');   // N-09 brings its own full stop
        }
        $shape = self::shape(MessageTemplates::withoutEmpty($text, $vars));
        $params = array_map(function (string $group) use ($vars) {
            // no line breaks and no long spaces inside a value (Meta's rule), and never an empty one
            $value = trim(preg_replace('/\s+/u', ' ', MessageTemplates::fill($group, $vars)));

            return $value === '' ? self::EMPTY : $value;
        }, $shape['groups']);

        return [
            'name' => self::name($code, $key, $shape['text']), 'auth' => false, 'params' => $params,
            'text' => preg_replace_callback('/\{\{(\d+)\}\}/', fn ($m) => $params[$m[1] - 1], $shape['text']),
        ];
    }

    /**
     * The templates a text of SET-05 needs at Meta: name => what is sent to create it.
     *
     * @return array<string, array>
     */
    public static function plan(string $code, string $body): array
    {
        if ($code === 'N-31') {
            return [self::CODE_NAME => [
                'name' => self::CODE_NAME, 'language' => self::LANGUAGE, 'category' => 'AUTHENTICATION',
                'components' => [
                    ['type' => 'BODY', 'add_security_recommendation' => true],
                    ['type' => 'FOOTER', 'code_expiration_minutes' => 10],
                    ['type' => 'BUTTONS', 'buttons' => [['type' => 'OTP', 'otp_type' => 'COPY_CODE']]],
                ],
            ]];
        }

        $plan = [];
        foreach (MessageTemplates::texts($code, $body) as $key => $text) {
            foreach (['x', ''] as $colour) {
                $shape = self::shape(MessageTemplates::withoutEmpty($text, ['اللون' => $colour]));
                $component = ['type' => 'BODY', 'text' => $shape['text']];
                if ($shape['groups'] !== []) {
                    $component['example'] = ['body_text' => [array_map(MessageTemplates::preview(...), $shape['groups'])]];
                }
                $name = self::name($code, $key, $shape['text']);
                $plan[$name] = ['name' => $name, 'language' => self::LANGUAGE, 'category' => 'UTILITY', 'components' => [$component]];
            }
        }

        return $plan;
    }

    /** What Meta holds: name => its row. @return array<string, array> @throws MetaError */
    public static function remote(MetaClient $client, string $accountId): array
    {
        return collect($client->all($accountId.'/message_templates', 'id,name,status,language,category,rejected_reason'))
            ->where('language', self::LANGUAGE)->keyBy('name')->all();
    }

    /**
     * Writes Meta's answer on the templates of SET-05: a text is «معتمد» when all its templates are, «مرفوض» when one is.
     * A text Meta never approved is not kept as the one to send: then nothing is sent and nothing is logged.
     *
     * @param  array<string, array>  $remote
     * @return array<string, string> code => status
     */
    public static function refresh(array $remote): array
    {
        $statuses = [];
        foreach (MessageTemplate::query()->get() as $t) {
            $names = array_keys(self::plan($t->code, $t->body));
            $status = self::status($names, $remote);
            $change = ['approval_status' => $status, 'provider_template_id' => $remote[$names[0]]['id'] ?? null];
            if ($status === MessageTemplate::APPROVED) {
                $change['approved_body'] = $t->body;
            } elseif ($t->approved_body !== '' && self::status(array_keys(self::plan($t->code, $t->approved_body)), $remote) !== MessageTemplate::APPROVED) {
                $change['approved_body'] = '';
            }
            // the version: a text saved meanwhile is not marked with the answer of the old one
            MessageTemplate::query()->whereKey($t->id)->where('version', $t->version)->update($change);
            $statuses[$t->code] = $status;
        }

        return $statuses;
    }

    /**
     * Sends Meta the texts it does not have yet, then reads the approvals. A text refused before is sent again only when
     * asked ($again): «اختبار الاتصال» and the command.
     *
     * @return list<array{code: string, name: string, status: string, category: string, reason: string}>
     *
     * @throws MetaError when the connection itself fails
     */
    public static function sync(bool $again = false): array
    {
        $client = MetaClient::saved();
        $account = (string) Settings::secret('wa_account_id');
        $remote = self::remote($client, $account);
        $report = [];

        foreach (MessageTemplate::query()->orderBy('code')->get() as $t) {
            foreach (self::plan($t->code, $t->body) as $name => $create) {
                if (! isset($remote[$name])) {
                    if ($t->approval_status === MessageTemplate::REJECTED && ! $again) {
                        $remote[$name] = ['status' => 'REJECTED'];
                    } else {
                        try {
                            $remote[$name] = $client->post($account.'/message_templates', $create);
                        } catch (MetaError $e) {
                            if ($e->metaCode !== 100) {
                                throw $e;   // the token, the limit, no answer: not about this text
                            }
                            $remote[$name] = ['status' => 'REJECTED', 'rejected_reason' => $e->detail];
                        }
                    }
                }
                $row = $remote[$name];
                $report[] = [
                    'code' => $t->code, 'name' => $name, 'status' => (string) ($row['status'] ?? 'PENDING'),
                    'category' => (string) ($row['category'] ?? $create['category']),
                    'reason' => ($row['rejected_reason'] ?? 'NONE') === 'NONE' ? '' : (string) $row['rejected_reason'],
                ];
            }
        }
        self::refresh($remote);

        return $report;
    }

    private static function status(array $names, array $remote): string
    {
        $all = array_map(fn (string $n) => strtoupper((string) ($remote[$n]['status'] ?? 'PENDING')), $names);

        return match (true) {
            array_intersect($all, ['REJECTED', 'PAUSED', 'DISABLED']) !== [] => MessageTemplate::REJECTED,
            array_unique($all) === ['APPROVED'] => MessageTemplate::APPROVED,
            default => MessageTemplate::PENDING,
        };
    }

    /** The text with {{1}}, {{2}} … and what each holds. Meta refuses a text that ends with a value: it gets a full stop. */
    private static function shape(string $text): array
    {
        $groups = [];
        $text = preg_replace_callback('/\{[^{}]+\}(?: +\{[^{}]+\})*/u', function ($m) use (&$groups) {
            $groups[] = $m[0];

            return '{{'.count($groups).'}}';
        }, trim($text));

        return ['text' => str_ends_with($text, '}}') ? $text.'.' : $text, 'groups' => $groups];
    }

    private static function name(string $code, string|int|null $key, string $text): string
    {
        return 'dania_'.strtolower(str_replace('-', '_', $key ?: $code)).'_'.substr(sha1($text), 0, 8);
    }
}
