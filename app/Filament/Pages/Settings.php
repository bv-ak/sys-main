<?php

namespace App\Filament\Pages;

use App\Services\SettingService;
use App\Settings\SettingDefinitions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use UnitEnum;

/**
 * システム設定（admin のみ）
 * 項目は app/Settings/SettingDefinitions.php で定義する。
 * 保存はパネル（グループ）ごと（各カード下の「保存」）。
 */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = '管理';

    protected static ?string $navigationLabel = 'システム設定';

    protected static ?string $title = 'システム設定';

    protected static ?int $navigationSort = 99;

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    /**
     * admin のみ（メニュー表示・URL直接アクセスとも）
     */
    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        // 'security.mfa_required' => true を ['security' => ['mfa_required' => true]] に展開して入力欄へ
        $this->form->fill(Arr::undot(SettingService::all()));
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];
        $meta = SettingService::meta();

        foreach (SettingDefinitions::groups() as $groupKey => $group) {
            $fields = [];

            foreach (SettingDefinitions::all() as $key => $definition) {
                if ($definition['group'] === $groupKey) {
                    $fields[] = ($definition['component'])($key)
                        ->hint(static::lastUpdatedText($meta[$key] ?? null))
                        ->hintColor('gray');
                }
            }

            $sections[] = Section::make($group['label'])
                ->description($group['description'] ?? null)
                ->columnSpanFull()
                ->schema($fields)
                ->footer([
                    // このパネルの項目だけを保存
                    Action::make("save_{$groupKey}")
                        ->label('保存')
                        ->action(fn () => $this->saveGroup($groupKey)),
                ]);
        }

        return $schema
            ->statePath('data')
            ->components($sections);
    }

    /**
     * 最終更新の表示文（例：最終更新：山田 太郎　2026/12/11 15:30）
     */
    protected static function lastUpdatedText(?array $meta): string
    {
        if ($meta === null) {
            return '未設定（初期値）';
        }

        $who = $meta['user'] ?? '不明';
        $when = $meta['updated_at']?->format('Y/m/d H:i') ?? '';

        return trim("最終更新：{$who}　{$when}");
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            // 保存ボタンは各パネル（カード）の下にある
            EmbeddedSchema::make('form'),
        ]);
    }

    /**
     * 1パネル（グループ）分を保存
     */
    public function saveGroup(string $groupKey): void
    {
        // 画面を経由しない操作の防止
        abort_unless(static::canAccess(), 403);

        $state = $this->form->getState();

        $values = [];
        foreach (SettingDefinitions::all() as $key => $definition) {
            if ($definition['group'] !== $groupKey) {
                continue; // 他のパネルの項目は保存しない
            }

            $values[$key] = data_get($state, $key);
        }

        SettingService::setMany($values, auth()->id());

        Notification::make()
            ->success()
            ->title(SettingDefinitions::groups()[$groupKey]['label'] . 'の設定を保存しました')
            ->send();
    }
}
