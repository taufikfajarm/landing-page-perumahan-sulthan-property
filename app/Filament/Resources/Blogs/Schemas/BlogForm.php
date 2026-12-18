<?php

namespace App\Filament\Resources\Blogs\Schemas;

use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\ArticleImageBlock;
use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\BlogAdBlock;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class BlogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Artikel')
                    ->description('Judul, URL slug, ringkasan, dan isi konten artikel')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul Artikel')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Tips Memilih Rumah Subsidi di Brebes')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug((string) $state))),
                        TextInput::make('slug')
                            ->label('Slug URL')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Terisi otomatis dari judul, dapat disesuaikan'),
                        Textarea::make('excerpt')
                            ->label('Ringkasan Artikel')
                            ->rows(3)
                            ->placeholder('Ringkasan singkat artikel yang tampil di halaman daftar blog...')
                            ->helperText('Opsional. Ditampilkan sebagai cuplikan di halaman daftar blog.')
                            ->columnSpanFull(),
                        RichEditor::make('content')
                            ->label('Konten Artikel')
                            ->required()
                            ->placeholder('Tulis isi artikel di sini...')
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('blog-content-images')
                            ->fileAttachmentsVisibility('public')
                            ->customBlocks([
                                ArticleImageBlock::class,
                                BlogAdBlock::class,
                            ])
                            ->helperText('Gunakan ikon Custom Blocks di toolbar (atau seret dari panel kanan) untuk menyelipkan gambar atau iklan di antara paragraf.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Gambar Utama')
                    ->description('Gambar sampul yang tampil di daftar dan header artikel')
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        FileUpload::make('featured_image')
                            ->label('Gambar Utama')
                            ->image()
                            ->disk('public')
                            ->acceptedFileTypes(['image/jpeg', 'image/jpg', 'image/png', 'image/webp'])
                            ->maxSize(5120)
                            ->directory('blog-images')
                            ->imageEditor()
                            ->imageResizeMode('cover')
                            ->imageResizeTargetWidth('1000')
                            ->helperText('Format: JPG, PNG, WebP. Maksimal 5MB.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Optimasi SEO')
                    ->description('Pengaturan metadata untuk mesin pencari (opsional)')
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextInput::make('meta_title')
                            ->label('Meta Title')
                            ->maxLength(255)
                            ->placeholder('Judul untuk hasil pencarian Google')
                            ->helperText('Kosongkan untuk menggunakan judul artikel'),
                        TextInput::make('meta_keywords')
                            ->label('Meta Keywords')
                            ->maxLength(255)
                            ->placeholder('perumahan brebes, rumah subsidi, kpr')
                            ->helperText('Pisahkan dengan koma'),
                        Textarea::make('meta_description')
                            ->label('Meta Description')
                            ->rows(2)
                            ->maxLength(500)
                            ->placeholder('Deskripsi singkat untuk hasil pencarian Google...')
                            ->helperText('Kosongkan untuk menggunakan ringkasan artikel')
                            ->columnSpanFull(),
                    ]),

                Section::make('Pengaturan Publikasi')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('is_published')
                            ->label('Publikasikan Artikel')
                            ->helperText('Aktifkan agar artikel tampil di website')
                            ->inline(false)
                            ->default(false),
                        DateTimePicker::make('published_at')
                            ->label('Tanggal & Waktu Publikasi')
                            ->native(false)
                            ->default(now()),
                        TextInput::make('views')
                            ->label('Jumlah Views')
                            ->numeric()
                            ->default(0)
                            ->disabled()
                            ->dehydrated(false)
                            ->hiddenOn('create'),
                    ]),
            ]);
    }
}
