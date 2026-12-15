<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Logo and the photos / badges shown on the itinerary. Day photos are set on each day block. */
class ImageSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $title = 'Logo & images';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.image-settings';

    public ?array $data = [];

    /** Branding keys holding one image, and those holding a list. */
    private const SINGLE = ['logo', 'logo_white'];

    private const LISTS = ['certifications', 'ferry_partners', 'partners'];

    /** Built-in cover photos, used for a collage slot that is left empty. */
    public const COLLAGE_DEFAULT = ['hero.jpg', 'c_deer.jpg', 'd1b.jpg', 'd5.jpg', 'd3.jpg', 'g2.jpg', 'c_palm.jpg'];

    private const COLLAGE_SLOTS = [
        1 => 'Photo 1 · tall, left (portrait, about 1000 × 1400 px)',
        2 => 'Photo 2 · portrait, about 700 × 1000 px',
        3 => 'Photo 3 · landscape, about 800 × 600 px',
        4 => 'Photo 4 · portrait, about 700 × 1000 px',
        5 => 'Photo 5 · portrait, about 700 × 1000 px',
        6 => 'Photo 6 · landscape, about 800 × 600 px',
        7 => 'Photo 7 · landscape, about 800 × 600 px',
    ];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    /** Built-in images are stored as bare file names; the upload field needs their path inside public/. */
    public static function toPath(?string $file): ?string
    {
        return blank($file) || str_contains($file, '/') ? $file : 'itinerary/img/'.$file;
    }

    public function mount(): void
    {
        $b = Setting::get('branding', []);
        $state = [];
        foreach (self::SINGLE as $k) {
            $state[$k] = static::toPath($b[$k] ?? $k.'.png');
        }
        foreach (self::LISTS as $k) {
            $state[$k] = array_map(static::toPath(...), $b[$k] ?? []);
        }
        foreach (self::COLLAGE_SLOTS as $i => $label) {
            $state['collage_'.$i] = static::toPath($b['collage'][$i - 1] ?? self::COLLAGE_DEFAULT[$i - 1]);
        }
        $this->form->fill($state);
    }

    public static function upload(string $name, string $dir): FileUpload
    {
        return FileUpload::make($name)->disk('site')->directory('uploads/'.$dir)->visibility('public')
            ->image()->imageEditor()->maxSize(1024)->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp']);
    }

    public function form(Schema $schema): Schema
    {
        $logos = fn (string $n) => static::upload($n, 'branding')->multiple()->reorderable()->appendFiles()->panelLayout('grid');

        return $schema->statePath('data')->components([
            Section::make('How to change images')->compact()
                ->description('Add: drag a file onto a box or click Browse. Edit: click the pencil on an image to crop or rotate it. '
                    .'Remove: click the × on an image. Replace: remove it, then add the new one. Click Save (top or bottom) when you are done.'),
            Section::make('Logo')->columns(2)
                ->description('PNG with a transparent background, about 1200 × 430 px (a wide logo, around 2.8 : 1), under 300 KB.')
                ->schema([
                    static::upload('logo', 'branding')->label('Logo for white backgrounds')->required()
                        ->helperText('Cover page, watermark and the admin panel. Navy lettering.'),
                    static::upload('logo_white', 'branding')->label('Logo for the navy page headers')->required()
                        ->helperText('Same logo with white lettering, so it shows on navy blue.'),
                ]),
            Section::make('Cover photo collage (page 1)')->columns(4)
                ->description('7 photos in a fixed layout. JPG, under 400 KB each. Photos are cropped to fit, so keep the subject in the centre. '
                    .'An empty box falls back to the built-in photo.')
                ->schema(collect(self::COLLAGE_SLOTS)->map(fn ($label, $i) => static::upload('collage_'.$i, 'cover')->label($label)
                    ->columnSpan($i === 1 ? 2 : 1))->values()->all()),
            Section::make('Badges and partner logos')
                ->description('PNG or JPG logos, about 300 × 300 px (square or wide), under 150 KB each. They print about 1 cm tall. Drag to reorder.')
                ->schema([
                    $logos('certifications')->label('Certified & recognised by (page 1)'),
                    $logos('ferry_partners')->label('Ferry & travel partners (page 1)'),
                    $logos('partners')->label('Recognised by & ferry partners strip (last page)'),
                ]),
            Section::make('Day photos')
                ->description('Each day\'s photo is set on its day block: Content library → Day Plans → edit a day. Landscape JPG, about 1200 × 900 px (4 : 3), under 300 KB.'),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')->label('Save')->action(fn () => $this->save()),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $b = Setting::get('branding', []);
        foreach (self::SINGLE as $k) {
            $b[$k] = $state[$k] ?? $b[$k] ?? null;
        }
        foreach (self::LISTS as $k) {
            $b[$k] = array_values($state[$k] ?? []);
        }
        $b['collage'] = collect(self::COLLAGE_SLOTS)->keys()
            ->map(fn ($i) => ($state['collage_'.$i] ?? null) ?: self::COLLAGE_DEFAULT[$i - 1])->values()->all();
        Setting::put('branding', $b);
        Notification::make()->title('Saved. New itineraries and previews use these images.')->success()->send();
    }
}
