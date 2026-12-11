<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Console\Exception\InvalidOptionException;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * 管理者（admin）ユーザーを作成する
 *
 * 使い方：php artisan app:create-admin
 *         php artisan app:create-admin --email=admin@example.com --name="管理者"
 *
 * ・パスワードは実行時に入力（ファイルやコマンド履歴に残さないため、オプションでは受け付けない）
 * ・登録済みのメールアドレスの場合は、確認のうえ admin・有効に変更する（パスワードは変えない）
 * ・論理削除済みのユーザーの場合は、確認のうえ復元して admin・有効にする
 */
class CreateAdminUser extends Command
{
    protected $signature = 'app:create-admin
                            {--email= : メールアドレス}
                            {--name= : 名前（新規作成時のみ使用）}';

    protected $description = '管理者（admin）ユーザーを作成する（登録済みの場合は admin に変更）';

    public function handle(): int
    {
        $email = $this->askEmail();

        // 論理削除済みも含めて探す（メールアドレスは削除済みとも重複できないため）
        $existing = User::withTrashed()->where('email', $email)->first();

        if ($existing !== null) {
            return $this->promoteExisting($existing);
        }

        $name = $this->askName();
        $password = $this->askPassword();

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password, // モデルの casts で自動的にハッシュ化
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->info("管理者ユーザーを作成しました：{$user->name}（{$user->email}）");

        return self::SUCCESS;
    }

    /**
     * 登録済みユーザーを admin・有効に変更（削除済みなら復元）
     */
    private function promoteExisting(User $user): int
    {
        $state = $user->trashed() ? '削除済み' : '登録済み';
        $role = $user->role?->getLabel() ?? '未設定';

        $this->warn("このメールアドレスは{$state}のユーザーです：{$user->name}（権限：{$role}）");

        $question = $user->trashed()
            ? 'このユーザーを復元して、管理者（有効）に変更しますか？'
            : 'このユーザーを管理者（有効）に変更しますか？';

        if (! confirm($question, default: false, yes: 'はい', no: 'いいえ')) {
            $this->line('中止しました。変更はありません。');

            return self::FAILURE;
        }

        if ($user->trashed()) {
            $user->restore();
        }

        $user->forceFill([
            'role' => UserRole::Admin,
            'is_active' => true,
        ])->save();

        $this->info("管理者（有効）に変更しました：{$user->name}（{$user->email}）※パスワードは変更していません");

        return self::SUCCESS;
    }

    private function askEmail(): string
    {
        $rules = ['required', 'email', 'max:255'];
        $option = trim((string) $this->option('email'));

        if ($option !== '') {
            $this->validateOrFail('メールアドレス', $option, $rules);

            return $option;
        }

        return trim(text(
            label: 'メールアドレス',
            required: true,
            validate: fn (string $value): ?string => $this->firstError(trim($value), $rules),
        ));
    }

    private function askName(): string
    {
        $rules = ['required', 'string', 'max:255'];
        $option = trim((string) $this->option('name'));

        if ($option !== '') {
            $this->validateOrFail('名前', $option, $rules);

            return $option;
        }

        return trim(text(
            label: '名前',
            required: true,
            validate: fn (string $value): ?string => $this->firstError(trim($value), $rules),
        ));
    }

    /**
     * パスワード（8文字以上・確認用と一致するまで繰り返す）
     */
    private function askPassword(): string
    {
        while (true) {
            $password = password(
                label: 'パスワード（8文字以上）',
                required: true,
                validate: fn (string $value): ?string => $this->firstError($value, ['required', 'string', 'min:8', 'max:255']),
            );

            $confirmation = password(label: 'パスワード（確認）', required: true);

            if ($password === $confirmation) {
                return $password;
            }

            $this->error('確認用のパスワードが一致しません。もう一度入力してください。');
        }
    }

    /**
     * 入力チェックの最初のエラー（問題なければ null）
     * ※日本語の言語ファイルがなくても日本語で表示されるよう、メッセージをここで指定
     */
    private function firstError(string $value, array $rules): ?string
    {
        $validator = Validator::make(['value' => $value], ['value' => $rules], [
            'required' => '入力してください。',
            'email' => 'メールアドレスの形式で入力してください。',
            'max' => ':max文字以内で入力してください。',
            'min' => ':min文字以上で入力してください。',
            'string' => '文字列で入力してください。',
        ]);

        return $validator->fails() ? $validator->errors()->first('value') : null;
    }

    /**
     * オプションで渡された値をチェックし、不正ならエラーで終了する
     */
    private function validateOrFail(string $label, string $value, array $rules): void
    {
        $error = $this->firstError($value, $rules);

        if ($error !== null) {
            throw new InvalidOptionException("{$label}：{$error}");
        }
    }
}
