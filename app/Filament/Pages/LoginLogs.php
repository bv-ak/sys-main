<?php

namespace App\Filament\Pages;

use App\Services\LoginLogger;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Filament\Support\Enums\Width;
use UnitEnum;

/**
 * ログインログ（storage/app/login/YYYYMM.log を月ごとに表示・管理者のみ）
 */
class LoginLogs extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = '管理';

    protected static ?string $navigationLabel = 'ログインログ';

    protected static ?string $title = 'ログインログ';

    // 一覧は列が多いため、画面の横幅いっぱいに表示する
    protected Width|string|null $maxContentWidth = Width::Full;

    protected static ?int $navigationSort = 100; // 「システム設定」(99) の下

    /**
     * 種別の表示名と色
     */
    private const TYPES = [
        'login' => ['label' => 'ログイン', 'color' => 'success'],
        'remember_login' => ['label' => '自動ログイン', 'color' => 'info'],
        'failed' => ['label' => '失敗', 'color' => 'danger'],
        'logout' => ['label' => 'ログアウト', 'color' => 'gray'],
    ];

    /**
     * 管理者のみ（メニュー表示・URL直接アクセスとも）
     */
    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        $months = LoginLogger::months();

        return $table
            ->records(fn (?array $filters, ?string $search, int|string $page, int|string $recordsPerPage): LengthAwarePaginator => $this->getLogRecords($filters, $search, $page, $recordsPerPage))
            ->columns([
                TextColumn::make('datetime')
                    ->label('日時'),
                TextColumn::make('type')
                    ->label('種別')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::TYPES[$state]['label'] ?? $state)
                    ->color(fn (string $state): string => self::TYPES[$state]['color'] ?? 'gray'),
                TextColumn::make('user_name')
                    ->label('ユーザー')
                    ->placeholder('―')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('メールアドレス')
                    ->placeholder('―')
                    ->searchable(),
                TextColumn::make('ip')
                    ->label('IP')
                    ->searchable(),
                TextColumn::make('user_agent')
                    ->label('ブラウザ等')
                    ->limit(40)
                    ->tooltip(fn (?string $state): ?string => $state),
            ])
            ->filters([
                SelectFilter::make('month')
                    ->label('表示月')
                    ->options(collect($months)->mapWithKeys(fn (string $ym): array => [
                        $ym => substr($ym, 0, 4) . '年' . (int) substr($ym, 4, 2) . '月',
                    ])->all())
                    ->default($this->defaultMonth($months))
                    ->selectablePlaceholder(false),
                SelectFilter::make('type')
                    ->label('種別')
                    ->options(collect(self::TYPES)->map(fn (array $t): string => $t['label'])->all()),
            ], layout: FiltersLayout::AboveContent)
            ->deferFilters(false) // 選んだらすぐ切り替える
            ->headerActions([
                Action::make('download')
                    ->label('CSVダウンロード')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->disabled(fn (): bool => LoginLogger::path($this->selectedMonth()) === null)
                    ->action(function (): ?BinaryFileResponse {
                        $month = $this->selectedMonth();
                        $path = LoginLogger::path($month);

                        if ($path === null) {
                            return null;
                        }

                        return response()->download($path, "login_{$month}.csv", [
                            'Content-Type' => 'text/csv; charset=UTF-8',
                        ]);
                    }),
            ])
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(50)
            ->emptyStateHeading('ログはありません');
    }

    /**
     * 初期表示の月（今月のファイルがなければ、ファイルがある最新の月）
     *
     * @param  list<string>  $months
     */
    private function defaultMonth(array $months): ?string
    {
        $current = now()->format('Ym');

        return in_array($current, $months, true) ? $current : ($months[0] ?? null);
    }

    /**
     * 選択中の月
     */
    private function selectedMonth(): ?string
    {
        return $this->tableFilters['month']['value'] ?? $this->defaultMonth(LoginLogger::months());
    }

    /**
     * 表示するログ（新しい順・種別の絞り込み・検索・ページ分け）
     */
    private function getLogRecords(?array $filters, ?string $search, int|string $page, int|string $recordsPerPage): LengthAwarePaginator
    {
        $month = $filters['month']['value'] ?? $this->defaultMonth(LoginLogger::months());
        $type = $filters['type']['value'] ?? null;

        $rows = collect(LoginLogger::read($month))
            ->map(fn (array $row, int $i): array => ['key' => (string) $i, ...$row]) // 行番号を識別子にする
            ->reverse()
            ->values();

        if (filled($type)) {
            $rows = $rows->where('type', $type)->values();
        }

        if (filled($search)) {
            $needle = mb_strtolower($search);
            $rows = $rows->filter(fn (array $row): bool => str_contains(
                mb_strtolower($row['user_name'] . ' ' . $row['email'] . ' ' . $row['ip']),
                $needle,
            ))->values();
        }

        $page = max(1, (int) $page);
        $perPage = $recordsPerPage === 'all' ? max(1, $rows->count()) : (int) $recordsPerPage;

        return new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
        );
    }
}
