<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FormLog;
use App\Services\PersonalDataMasker;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * 外部フォームからのログ受信 API
 * - api_key を .env の API_KEY_FIT と照合
 * - 同じ ip からの送信は 60 秒に 1 回まで
 * - 受信状況は storage/logs/form-YYYY-MM-DD.log にも記録
 * - 名前・メールアドレスはマスクしてから保存・ログ記録（DB列・payload・ファイルログ）
 */
class FormApiController extends Controller
{
    /**
     * 同じ ip から再送信できるまでの秒数
     */
    private const RESEND_SECONDS = 60;

    /**
     * 受信する項目（form_logs の列名と同じ）
     */
    private const FIELDS = ['sender_name', 'email', 'url', 'subject', 'code', 'desired'];

    /**
     * 文字数上限（string 列）
     */
    private const MAX_LENGTH = 255;

    public function store(Request $request): Response
    {
        $log = Log::channel('form');
        $remoteIp = $request->ip();

        // GET：旧システム互換のため OK を返すだけ（保存しない）
        if (! $request->isMethod('post')) {
            $log->info('GET受信（保存なし）', ['remote_ip' => $remoteIp]);

            return response('OK');
        }

        // APIキー照合（未設定の場合はすべて拒否）
        $expected = (string) config('services.fit.api_key');
        $given = $this->text($request, 'api_key') ?? '';

        if ($expected === '' || ! hash_equals($expected, $given)) {
            $log->warning('APIキー不一致', ['remote_ip' => $remoteIp, 'ip' => $this->text($request, 'ip')]);

            return response('API KEY ERROR', 401);
        }

        // 連投防止（フォーム利用者の ip ごと。ip が無ければ送信元サーバーの IP）
        $ip = $this->limited($this->text($request, 'ip'), 45) ?? $remoteIp;
        $limiterKey = 'form-api:' . $ip;

        if (RateLimiter::tooManyAttempts($limiterKey, 1)) {
            $log->warning('連投のため停止', ['ip' => $ip, 'remote_ip' => $remoteIp]);

            return response('TOO MANY REQUESTS', 429);
        }

        RateLimiter::hit($limiterKey, self::RESEND_SECONDS);

        // 保存
        $data = [];
        foreach (self::FIELDS as $field) {
            $value = $this->text($request, $field);
            $data[$field] = in_array($field, ['url', 'desired'], true)
                ? $value
                : $this->limited($value, self::MAX_LENGTH);
        }

        // 個人情報のマスク（DB列・payload・ファイルログすべて）
        $data['sender_name'] = PersonalDataMasker::name($data['sender_name']);
        $data['email'] = PersonalDataMasker::email($data['email']);

        $payload = $request->except('api_key');
        if (array_key_exists('sender_name', $payload)) {
            $payload['sender_name'] = $data['sender_name'];
        }
        if (array_key_exists('email', $payload)) {
            $payload['email'] = $data['email'];
        }

        $formLog = FormLog::create($data + [
            'ip' => $ip,
            'remote_ip' => $remoteIp,
            'payload' => $payload,
        ]);

        $log->info('保存', ['id' => $formLog->id, 'ip' => $ip] + $data);

        return response('OK');
    }

    /**
     * リクエスト値を文字列で取得（未送信・空・配列などは null）
     */
    private function text(Request $request, string $key): ?string
    {
        $value = $request->input($key);

        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * 文字数を上限で切り詰める
     */
    private function limited(?string $value, int $max): ?string
    {
        return $value === null ? null : mb_substr($value, 0, $max);
    }
}
