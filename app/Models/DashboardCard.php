<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * ダッシュボードの自由表示カード（お知らせ・機能紹介など）
 */
class DashboardCard extends Model
{
    /**
     * 画像の保存先（public ディスク）
     */
    public const IMAGE_DISK = 'public';

    public const IMAGE_DIRECTORY = 'dashboard-cards';

    protected $fillable = [
        'title',
        'body',
        'image_path',
        'is_visible',
        'sort_order',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // 保存のたびに、最終更新者を操作したユーザーにする（ログインユーザーがいる場合）
        // ※変更がない保存はLaravelが更新自体を行わないため、最終更新者・日時は変わらない
        static::saving(function (DashboardCard $card): void {
            if (auth()->check()) {
                $card->user_id = auth()->id();
            }
        });

        // 画像を差し替え・削除したら、古い画像ファイルを消す
        static::updated(function (DashboardCard $card): void {
            if ($card->wasChanged('image_path')) {
                static::deleteImageFile($card->getOriginal('image_path'));
            }
        });

        // カードを削除したら、画像ファイルも消す
        static::deleted(function (DashboardCard $card): void {
            static::deleteImageFile($card->image_path);
        });
    }

    /**
     * 本文：保存時に改行コードを \n に統一（どの画面から保存しても同じ扱いにする）
     */
    protected function body(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => str_replace(["\r\n", "\r"], "\n", $value ?? ''),
        );
    }

    /**
     * 最終更新者
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * ダッシュボードに出すカード（表示ON・本文あり・表示順）
     */
    public function scopeForDashboard(Builder $query): Builder
    {
        return $query->where('is_visible', true)
            ->where('body', '<>', '')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * 画像のURL（画像なしは null）
     * APP_URL ではなく、開いている画面のURLを基準にする（ローカル・本番どちらでも表示されるように）
     */
    public function imageUrl(): ?string
    {
        return filled($this->image_path) ? asset('storage/' . $this->image_path) : null;
    }

    /**
     * 画像ファイルを削除（パスが空なら何もしない）
     */
    private static function deleteImageFile(?string $path): void
    {
        if (filled($path)) {
            Storage::disk(self::IMAGE_DISK)->delete($path);
        }
    }
}
