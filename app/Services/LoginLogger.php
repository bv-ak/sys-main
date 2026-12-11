<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ログイン記録（テキストファイルに1行ずつ追記）
 *
 * 保存先：storage/app/login/YYYYMM.log（月ごと・全ユーザー共通）
 * 形式  ：CSV（UTF-8・BOMなし）
 *   日時, 種別, user_id, ユーザー名, 入力されたメールアドレス, IP, ユーザーエージェント
 *
 * 種別：login=ログイン成功 / remember_login=ログイン状態保持による自動ログイン
 *       failed=ログイン失敗 / logout=ログアウト
 *
 * ・パスワードは記録しない
 * ・書き込みに失敗しても本来の処理は止めない（laravel.log に記録）
 */
class LoginLogger
{
    private const DIR = 'app/login';

    /**
     * 1行の項目名（書き込み・読み込み共通の並び順）
     */
    public const COLUMNS = ['datetime', 'type', 'user_id', 'user_name', 'email', 'ip', 'user_agent'];

    public static function log(string $type, ?int $userId = null, ?string $userName = null, ?string $email = null): void
    {
        try {
            $request = request();
            $now = now();

            $row = [
                $now->format('Y-m-d H:i:s'),
                $type,
                $userId ?? '',
                $userName ?? '',
                $email ?? '',
                $request->ip() ?? '',
                $request->userAgent() ?? '',
            ];

            $dir = storage_path(self::DIR);

            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $fp = fopen($dir . '/' . $now->format('Ym') . '.log', 'a');

            try {
                flock($fp, LOCK_EX); // 同時書き込みで行が混ざらないように
                fputcsv($fp, $row, ',', '"', '');
                fflush($fp);
                flock($fp, LOCK_UN);
            } finally {
                fclose($fp);
            }
        } catch (Throwable $e) {
            Log::error('ログイン記録の書き込みに失敗しました', [
                'type' => $type,
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * ログファイルがある月の一覧（新しい順）　例：['202611', '202610']
     *
     * @return list<string>
     */
    public static function months(): array
    {
        $files = glob(storage_path(self::DIR) . '/*.log') ?: [];

        $months = [];
        foreach ($files as $file) {
            if (preg_match('/^(\d{6})\.log$/', basename($file), $m)) {
                $months[] = $m[1];
            }
        }

        rsort($months);

        return $months;
    }

    /**
     * 指定月のファイルパス（ない・不正な指定は null）
     */
    public static function path(?string $ym): ?string
    {
        if ($ym === null || ! preg_match('/^\d{6}$/', $ym)) {
            return null; // パスの書き換え（../ など）を防ぐ
        }

        $path = storage_path(self::DIR) . '/' . $ym . '.log';

        return is_file($path) ? $path : null;
    }

    /**
     * 指定月のログ（ファイルの並び順＝古い順）
     *
     * @return list<array<string, string>>
     */
    public static function read(?string $ym): array
    {
        $path = static::path($ym);

        if ($path === null) {
            return [];
        }

        $rows = [];
        $fp = fopen($path, 'r');

        try {
            flock($fp, LOCK_SH);

            while (($line = fgetcsv($fp, null, ',', '"', '')) !== false) {
                if ($line === [null]) {
                    continue; // 空行
                }

                $line = array_pad(array_slice($line, 0, count(self::COLUMNS)), count(self::COLUMNS), '');
                $rows[] = array_combine(self::COLUMNS, $line);
            }

            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }

        return $rows;
    }

    /**
     * 指定ユーザーの直近のログイン（新しい順）
     * 新しい月のファイルから順に探す（最大 $maxMonths か月分）
     * $types  : 対象の種別（既定は自動ログイン remember_login も含む）
     * $before : この日時（Y-m-d H:i:s）より前の記録だけ（null は制限なし）
     *
     * @return list<array<string, string>>
     */
    public static function recentLogins(int $userId, int $limit = 2, int $maxMonths = 12, array $types = ['login', 'remember_login'], ?string $before = null): array
    {
        $found = [];

        foreach (array_slice(static::months(), 0, $maxMonths) as $ym) {
            $rows = array_reverse(static::read($ym));

            foreach ($rows as $row) {
                if ($row['user_id'] === (string) $userId
                    && in_array($row['type'], $types, true)
                    && ($before === null || $row['datetime'] < $before)) {
                    $found[] = $row;

                    if (count($found) >= $limit) {
                        return $found;
                    }
                }
            }
        }

        return $found;
    }
}
