<?php

namespace App\Filament\Widgets;

use App\Models\DashboardCard;
use Filament\Widgets\Widget;

/**
 * ダッシュボードの自由表示カード（お知らせ・機能紹介など、全ユーザーに表示）
 * 内容は メニュー「管理」→「ダッシュボードカード」で編集する（管理者・マネージャーのみ）
 * 表示ON・本文ありのカードを表示順に、横幅いっぱいで縦に並べる
 */
class DashboardCardsWidget extends Widget
{
    protected string $view = 'filament.widgets.dashboard-cards';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 150; // 標準のカード（アカウント・Filament情報）の下

    /**
     * 表示するカードが1枚もなければ、ウィジェットごと出さない
     */
    public static function canView(): bool
    {
        return DashboardCard::query()->forDashboard()->exists();
    }

    /**
     * 表示用のカード一覧
     *
     * @return array<int, array{title: string, image: ?string, html: string, updated: string}>
     */
    public function getCards(): array
    {
        return DashboardCard::query()
            ->forDashboard()
            ->with('user:id,name')
            ->get()
            ->map(fn (DashboardCard $card): array => [
                'title' => $card->title,
                'image' => $card->imageUrl(),
                'html' => static::toHtml($card->body),
                'updated' => trim('最終更新：' . ($card->user?->name ?? '') . '　' . $card->updated_at?->format('Y/m/d H:i')),
            ])
            ->all();
    }

    /**
     * 本文のHTML
     * 全体をエスケープしたうえで、http(s):// のURLだけをリンクにする（HTMLタグは無効）
     * 改行・空白は blade 側の white-space: pre-wrap で再現する
     */
    private static function toHtml(string $body): string
    {
        // URL部分で分割（奇数番目がURL）。日本語や括弧の手前でURLを区切る
        $parts = preg_split('~(https?://[A-Za-z0-9\-._\~:/?#\[\]@!$&*+,;=%]+)~', $body, -1, PREG_SPLIT_DELIM_CAPTURE);

        $html = '';
        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) {
                $html .= e($part);
                continue;
            }

            // 文末の句読点はURLに含めない（例：「https://example.com.」）
            $url = rtrim($part, '.,!?;:');
            $tail = substr($part, strlen($url));

            $html .= '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer"'
                . ' style="color: var(--primary-600); text-decoration: underline;">' . e($url) . '</a>'
                . e($tail);
        }

        return $html;
    }
}
