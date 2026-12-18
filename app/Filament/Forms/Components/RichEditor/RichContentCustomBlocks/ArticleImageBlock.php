<?php

namespace App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArticleImageBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'article_image';
    }

    public static function getLabel(): string
    {
        return 'Sisipkan Gambar';
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->schema([
                FileUpload::make('image')
                    ->label('Gambar')
                    ->image()
                    ->disk('public')
                    ->directory('blog-content-images')
                    ->visibility('public')
                    ->acceptedFileTypes(['image/jpeg', 'image/jpg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->imageEditor()
                    ->required()
                    ->helperText('Format: JPG, PNG, WebP. Maksimal 5MB.'),
                TextInput::make('caption')
                    ->label('Keterangan Gambar (Opsional)')
                    ->maxLength(255)
                    ->placeholder('Contoh: Tampak depan rumah tipe 36/72'),
                TextInput::make('alt')
                    ->label('Teks Alternatif / Alt Text (Opsional)')
                    ->maxLength(255)
                    ->placeholder('Deskripsi singkat gambar untuk SEO'),
            ]);
    }

    public static function getPreviewLabel(array $config): string
    {
        $caption = $config['caption'] ?? null;

        return filled($caption)
            ? 'Gambar: ' . Str::limit($caption, 40)
            : 'Gambar Artikel';
    }

    public static function toPreviewHtml(array $config): string
    {
        $image = $config['image'] ?? null;

        if (blank($image)) {
            return '<div style="padding:12px;border:1px dashed #d1d5db;border-radius:8px;text-align:center;color:#6b7280;font-size:13px;">Gambar belum dipilih</div>';
        }

        $url = e(Storage::disk('public')->url($image));
        $caption = filled($config['caption'] ?? null)
            ? '<p style="margin:6px 0 0;font-size:12px;color:#6b7280;font-style:italic;text-align:center;">' . e($config['caption']) . '</p>'
            : '';

        return '<div style="padding:8px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;">'
            . '<img src="' . $url . '" alt="" style="max-height:220px;width:auto;margin:0 auto;display:block;border-radius:6px;object-fit:cover;" />'
            . $caption
            . '</div>';
    }

    public static function toHtml(array $config, array $data): ?string
    {
        $image = $config['image'] ?? null;

        if (blank($image)) {
            return '';
        }

        $url = e(Storage::disk('public')->url($image));
        $alt = e($config['alt'] ?? $config['caption'] ?? 'Gambar artikel');
        $captionHtml = filled($config['caption'] ?? null)
            ? '<figcaption class="mt-2 text-center text-sm text-gray-500 italic">' . e($config['caption']) . '</figcaption>'
            : '';

        return '<figure class="article-figure my-6">'
            . '<img src="' . $url . '" alt="' . $alt . '" class="w-full rounded-xl shadow-md" loading="lazy">'
            . $captionHtml
            . '</figure>';
    }
}

