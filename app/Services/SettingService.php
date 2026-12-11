<?php

namespace App\Services;

use App\Models\Setting;
use App\Settings\SettingDefinitions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * アプリ設定の取得・保存
 *
 * 使い方：
 *   SettingService::get('security.mfa_required'); // => false（bool）
 */
class SettingService
{
    private const CACHE_KEY = 'app_settings';

    private const TABLE_READY_KEY = 'settings.table_ready';

    /**
     * 設定値を取得（DBに値がなければ定義の初期値）
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $stored = static::stored();

        if (array_key_exists($key, $stored)) {
            return $stored[$key];
        }

        return SettingDefinitions::get($key)['default'] ?? $default;
    }

    /**
     * 定義済みの全項目の値（DB値＋初期値）
     */
    public static function all(): array
    {
        $values = [];

        foreach (array_keys(SettingDefinitions::all()) as $key) {
            $values[$key] = static::get($key);
        }

        return $values;
    }

    /**
     * 各項目の最終更新情報（設定画面の表示用・キャッシュしない）
     *
     * @return array<string, array{user: ?string, updated_at: ?\Illuminate\Support\Carbon}>
     */
    public static function meta(): array
    {
        return Setting::query()
            ->with('user:id,name')
            ->get(['key', 'user_id', 'updated_at'])
            ->mapWithKeys(fn (Setting $s) => [$s->key => [
                'user' => $s->user?->name,
                'updated_at' => $s->updated_at,
            ]])
            ->all();
    }

    /**
     * まとめて保存（値が変わった項目だけ更新し、更新者を記録）
     * 戻り値：実際に値が変わった項目　[キー => ['old' => 変更前, 'new' => 変更後]]
     * （DBに行がない項目の「変更前」は定義の初期値）
     *
     * @param  array<string, mixed>  $values
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public static function setMany(array $values, ?int $userId): array
    {
        $changes = [];

        DB::transaction(function () use ($values, $userId, &$changes) {
            foreach ($values as $key => $value) {
                $definition = SettingDefinitions::get($key);

                if ($definition === null) {
                    continue; // 未定義のキーは保存しない
                }

                $type = $definition['type'];
                $encoded = static::encode($value, $type);

                $setting = Setting::firstOrNew(['key' => $key]);

                if ($setting->exists && $setting->value === $encoded) {
                    continue; // 変更なし（更新者を書き換えない）
                }

                $old = $setting->exists
                    ? static::decode($setting->value, $type)
                    : $definition['default'];

                if (static::encode($old, $type) !== $encoded) {
                    $changes[$key] = ['old' => $old, 'new' => static::decode($encoded, $type)];
                }

                $setting->fill([
                    'value' => $encoded,
                    'type' => $type,
                    'group' => $definition['group'],
                    'user_id' => $userId,
                ])->save();
            }
        });

        Cache::forget(self::CACHE_KEY);

        return $changes;
    }

    /**
     * DBに保存済みの値（型変換済み・キャッシュ）
     */
    private static function stored(): array
    {
        // 初回の migrate 前など、テーブルがまだ無いときは初期値で動かす（キャッシュもしない）
        if (! static::tableExists()) {
            return [];
        }

        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            return Setting::query()
                ->get(['key', 'value', 'type'])
                ->mapWithKeys(fn (Setting $s) => [$s->key => static::decode($s->value, $s->type)])
                ->all();
        });
    }

    /**
     * settings テーブルがあるか
     * 一度あると分かれば、そのアプリ起動中は確認しない（アプリのコンテナに記録）
     */
    private static function tableExists(): bool
    {
        if (app()->bound(self::TABLE_READY_KEY)) {
            return true;
        }

        if (! Schema::hasTable('settings')) {
            return false;
        }

        app()->instance(self::TABLE_READY_KEY, true);

        return true;
    }

    private static function encode(mixed $value, string $type): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'integer' => (string) (int) $value,
            'boolean' => $value ? '1' : '0',
            'json' => json_encode($value, JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }

    private static function decode(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'integer' => (int) $value,
            'boolean' => $value === '1',
            'json' => json_decode($value, true),
            default => $value,
        };
    }
}
