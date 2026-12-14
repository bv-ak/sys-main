<?php

namespace App\Services;

/**
 * 個人情報（名前・メールアドレス）のマスク処理
 *
 * ルール（文字列全体を1つとして扱い、スペースも1文字として数える）
 * ・3文字以上：先頭と末尾を * にする      例）山田 太郎 → *田 太*
 * ・2文字    ：先頭だけ * にする          例）山田 → *田
 * ・1文字    ：名前はそのまま／メールのローカル部は * にする
 * ・空・null ：そのまま
 *
 * メールアドレスは @ より前（ローカル部）だけをマスクし、ドメインは残す。
 *   例）taro@example.com → *ar*@example.com
 */
class PersonalDataMasker
{
    private const MASK = '*';

    /**
     * 名前をマスクする
     */
    public static function name(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        if (mb_strlen($value) === 1) {
            return $value;
        }

        return self::mask($value);
    }

    /**
     * メールアドレスをマスクする（ドメインはそのまま）
     * @ が無い値は全体をローカル部として扱う
     */
    public static function email(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $at = mb_strrpos($value, '@');
        $local = $at === false ? $value : mb_substr($value, 0, $at);
        $domain = $at === false ? '' : mb_substr($value, $at);

        if ($local === '') {
            return $value;
        }

        return self::mask($local) . $domain;
    }

    /**
     * 1文字→*、2文字→先頭を*、3文字以上→先頭と末尾を*
     */
    private static function mask(string $value): string
    {
        $length = mb_strlen($value);

        if ($length === 1) {
            return self::MASK;
        }

        if ($length === 2) {
            return self::MASK . mb_substr($value, 1);
        }

        return self::MASK . mb_substr($value, 1, $length - 2) . self::MASK;
    }
}
