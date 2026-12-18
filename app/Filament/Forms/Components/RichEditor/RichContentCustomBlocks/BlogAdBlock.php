<?php

namespace App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks;

use App\Models\BlogAd;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\Select;

class BlogAdBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'blog_ad';
    }

    public static function getLabel(): string
    {
        return 'Sisipkan Iklan / Ads';
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->schema([
                Select::make('ad_id')
                    ->label('Pilih Iklan')
                    ->options(fn (): array => ['random' => 'Iklan Aktif Acak (Otomatis)'] + BlogAd::active()
                        ->orderBy('title')
                        ->pluck('title', 'id')
                        ->all())
                    ->default('random')
                    ->searchable()
                    ->required()
                    ->helperText('Pilih iklan tertentu atau biarkan otomatis memilih dari iklan yang aktif.'),
                Select::make('display_style')
                    ->label('Tampilan Iklan')
                    ->options([
                        'auto' => 'Sesuai Tipe Iklan (Default)',
                        'banner' => 'Banner (Horizontal)',
                        'card' => 'Card (Compact)',
                    ])
                    ->default('auto')
                    ->required(),
            ]);
    }

    public static function getPreviewLabel(array $config): string
    {
        $adId = $config['ad_id'] ?? 'random';

        if ($adId === 'random' || blank($adId)) {
            return 'Iklan: Otomatis (Acak)';
        }

        $title = BlogAd::whereKey($adId)->value('title');

        return $title ? 'Iklan: ' . $title : 'Iklan #' . $adId;
    }

    public static function toPreviewHtml(array $config): string
    {
        $adId = $config['ad_id'] ?? 'random';
        $styleLabel = match ($config['display_style'] ?? 'auto') {
            'banner' => 'Banner Horizontal',
            'card' => 'Card Compact',
            default => 'Sesuai Tipe Iklan',
        };

        $adTitle = ($adId === 'random' || blank($adId))
            ? 'Iklan Aktif Acak (Otomatis)'
            : (BlogAd::whereKey($adId)->value('title') ?? 'Iklan tidak ditemukan');

        return '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;border:1px dashed #f59e0b;border-radius:8px;background:rgba(245,158,11,0.08);">'
            . '<div>'
            . '<div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#d97706;">Slot Iklan / Ads</div>'
            . '<div style="font-size:14px;font-weight:600;margin-top:2px;">' . e($adTitle) . '</div>'
            . '</div>'
            . '<span style="font-size:12px;padding:4px 10px;border-radius:9999px;background:rgba(245,158,11,0.16);color:#b45309;font-weight:500;">' . e($styleLabel) . '</span>'
            . '</div>';
    }

    public static function toHtml(array $config, array $data): ?string
    {
        $adId = $config['ad_id'] ?? 'random';

        if ($adId === 'random' || blank($adId)) {
            $ad = BlogAd::active()
                ->with(['housing', 'marketing'])
                ->inRandomOrder()
                ->first();
        } else {
            $ad = BlogAd::active()
                ->with(['housing', 'marketing'])
                ->find($adId);
        }

        if (! $ad) {
            return '';
        }

        $ad->incrementViews();

        $style = ($config['display_style'] ?? 'auto') === 'auto'
            ? $ad->ad_type
            : $config['display_style'];

        $componentView = $style === 'card'
            ? 'components.blog-ad-card'
            : 'components.blog-ad-banner';

        return '<div class="article-promo-slot my-6 not-prose">'
            . view($componentView, ['ad' => $ad])->render()
            . '</div>';
    }
}

