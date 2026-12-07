<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Mockup;
use App\Models\Page;
use App\Models\User;
use App\Services\Content\TemplateWriter;
use App\Services\Media\MediaStore;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /** Original taxonomy for a packaging-mockup library: [tagline, art shape, sub-collections]. */
    private const TAXONOMY = [
        'Boxes & Cartons' => ['Folding cartons, mailers and rigid boxes for retail and e-commerce.', 'box', [
            'Mailer Boxes' => 'mailer', 'Tuck-End Cartons' => 'box', 'Rigid Gift Boxes' => 'box', 'Shipping Cartons' => 'box', 'Sleeve & Tray Boxes' => 'mailer', 'Counter Display Boxes' => 'box',
        ]],
        'Pouches & Bags' => ['Flexible packaging from stand-up pouches to paper carriers.', 'pouch', [
            'Stand-Up Pouches' => 'pouch', 'Flat Sachets' => 'pouch', 'Coffee Bags' => 'pouch', 'Paper Carrier Bags' => 'bag', 'Canvas Totes' => 'bag',
        ]],
        'Bottles & Jars' => ['Glass and plastic containers for drinks, beauty and wellness.', 'bottle', [
            'Beverage Bottles' => 'bottle', 'Dropper Bottles' => 'bottle', 'Pump Dispensers' => 'bottle', 'Cosmetic Jars' => 'jar', 'Pantry Jars' => 'jar',
        ]],
        'Cans & Tins' => ['Aluminium cans and metal tins with wraparound artwork.', 'can', [
            'Drink Cans' => 'can', 'Food Tins' => 'jar', 'Aerosol Cans' => 'can',
        ]],
        'Tubes' => ['Squeeze, paper and stick tubes for cosmetics and personal care.', 'tube', [
            'Squeeze Tubes' => 'tube', 'Paper Tubes' => 'can', 'Balm Sticks' => 'tube',
        ]],
        'Cups & Food Service' => ['Takeaway packaging for cafés, restaurants and delivery brands.', 'cup', [
            'Hot Drink Cups' => 'cup', 'Takeaway Boxes' => 'mailer', 'Pizza Boxes' => 'mailer', 'Dessert Tubs' => 'jar',
        ]],
        'Labels & Stationery' => ['Labels, tags and printed pieces that complete a brand system.', 'label', [
            'Product Labels' => 'label', 'Swing Tags' => 'label', 'Sticker Sheets' => 'label', 'Brand Stationery' => 'label',
        ]],
        'Apparel & Merchandise' => ['Garments and branded goods for merch drops and uniforms.', 'shirt', [
            'T-Shirts' => 'shirt', 'Hoodies' => 'shirt',
        ]],
        'Screens & Signage' => ['Digital screens and printed signage for campaign presentations.', 'screen', [
            'Device Screens' => 'screen', 'Posters & Frames' => 'label',
        ]],
    ];

    private const VARIANTS = [
        ['Front View', 'Matte'], ['Three-Quarter View', 'Kraft'], ['Top-Down Flat Lay', 'Gloss'],
    ];

    public function run(): void
    {
        $this->seedAdmin();
        $this->seedPages();
        if (Category::exists()) {
            return;
        }

        $writer = new TemplateWriter;
        $media = app(MediaStore::class);
        $n = 0;
        $topOrder = 0;

        foreach (self::TAXONOMY as $topName => [$tagline, $topShape, $children]) {
            $top = Category::create(['name' => $topName, 'tagline' => $tagline, 'sort_order' => $topOrder++]);
            $this->fillCategory($top, $writer, collect($children)->keys()->all());

            $order = 0;
            foreach ($children as $childName => $shape) {
                $child = Category::create(['parent_id' => $top->id, 'name' => $childName, 'sort_order' => $order++]);
                $singular = Str::singular($childName);

                foreach (self::VARIANTS as $v => [$angle, $finish]) {
                    if ($v === 2 && $n % 2 === 0) {
                        continue;
                    }
                    $title = "{$finish} {$singular} Mockup – {$angle}";
                    $draft = $writer->write([
                        'type' => 'mockup', 'name' => "{$finish} {$singular}", 'category' => "{$topName} › {$childName}",
                        'specs' => ['View' => $angle, 'Finish' => $finish], 'related' => [['title' => "{$childName} mockups", 'url' => $child->publicPath()], ['title' => "{$topName} mockups", 'url' => $top->publicPath()], ['title' => 'all packaging mockups', 'url' => '/mockups']],
                    ]);
                    $stored = $media->storeGd(MockupArt::draw($shape, $n), 'mockups/demo', Str::slug($title));

                    $mockup = Mockup::create([
                        'category_id' => $child->id,
                        'title' => $title,
                        'summary' => $draft['summary'],
                        'content' => $draft['content'],
                        'specs' => ['View' => $angle, 'Finish' => $finish],
                        'file_formats' => ['PNG', 'PSD'],
                        'dimensions' => '4000 × 3000 px',
                        'license' => 'Commercial use',
                        'status' => 'published',
                        'published_at' => now()->subDays(120 - $n)->subMinutes($n * 7),
                        'is_featured' => $n % 9 === 0,
                        'is_premium' => $n % 5 === 3,
                        'cover_path' => $stored['path'], 'cover_width' => $stored['width'], 'cover_height' => $stored['height'], 'cover_bytes' => $stored['bytes'],
                        'cover_alt' => "{$finish} ".Str::lower($singular).' mockup, '.Str::lower($angle),
                        'seo_title' => Str::limit("{$finish} {$singular} Mockup – {$angle}", 60, ''),
                        'seo_description' => $draft['seo_description'],
                        'focus_keyword' => Str::lower("{$finish} {$singular} mockup"),
                        'source' => 'seed',
                    ]);
                    $mockup->syncTagNames([Str::lower($finish), Str::lower($singular), Str::lower(Str::before($angle, ' View')), 'packaging']);
                    $n++;
                }
                $this->fillCategory($child, $writer, []);
            }
        }
    }

    private function fillCategory(Category $category, TemplateWriter $writer, array $childNames): void
    {
        $children = Category::where('parent_id', $category->id)->get();
        $draft = $writer->write([
            'type' => 'category', 'name' => $category->name,
            'children' => $children->map(fn ($c) => ['title' => $c->name, 'url' => $c->publicPath()])->all(),
            'related' => Mockup::where('category_id', $category->id)->limit(3)->get()->map(fn ($m) => ['title' => $m->title, 'url' => $m->publicPath()])
                ->push(['title' => 'the full mockup library', 'url' => '/mockups'])->all(),
        ]);
        $category->update([
            'description' => $category->tagline ?: $draft['summary'],
            'content' => $draft['content'],
            'seo_title' => $draft['seo_title'],
            'seo_description' => $draft['seo_description'],
            'focus_keyword' => $draft['focus_keyword'],
        ]);
    }

    private function seedAdmin(): void
    {
        if (User::where('role', 'admin')->exists()) {
            return;
        }
        $password = env('SEED_ADMIN_PASSWORD') ?: Str::password(18, symbols: false);
        $user = new User(['name' => 'Administrator', 'email' => env('SEED_ADMIN_EMAIL', 'admin@example.com'), 'password' => $password]);
        $user->role = 'admin';
        $user->save();

        $this->command?->warn("Admin login → {$user->email} / {$password}  (change it after signing in)");
    }

    private function seedPages(): void
    {
        if (Page::exists()) {
            return;
        }
        Page::create([
            'title' => 'About', 'slug' => 'about', 'focus_keyword' => 'packaging mockups', 'seo_title' => 'About Us – Packaging Mockups Made for Designers',
            'seo_description' => 'Learn how our packaging mockups library helps designers and brands present packaging concepts with studio-quality previews.',
            'content' => "We build packaging mockups for designers who need to show an idea before a sample exists.\n\n## What we make\n\nEvery mockup in the library is composed like a studio photograph, so your artwork is the hero. Collections cover [boxes and cartons](/mockups/boxes-cartons), [pouches and bags](/mockups/pouches-bags), [bottles and jars](/mockups/bottles-jars) and more.\n\n## Who it is for\n\nBrand designers, packaging engineers, agencies and founders who present packaging to clients, retailers or investors. A convincing preview shortens approval cycles and avoids expensive sampling rounds.\n\n## How to start\n\nBrowse the [full mockup library](/mockups), pick the format closest to your pack, and place your print-ready artwork. If you are unsure which format fits, start from the collection page and compare angles side by side.\n\n## Our standards\n\nWe keep scenes simple, lighting consistent and proportions true to real packaging, so what you present is what can be produced. New formats are added regularly based on what designers ask for.",
        ]);
        Page::create([
            'title' => 'Mockup Licence', 'slug' => 'licence', 'focus_keyword' => 'mockup licence', 'seo_title' => 'Mockup Licence – What You Can and Cannot Do',
            'seo_description' => 'Understand the mockup licence: what you can do with images created from our packaging mockups, and what is not permitted.',
            'content' => "This page explains the mockup licence in plain language. Replace it with your own legal terms before launch.\n\n## What you can do\n\n- Use images you create from our mockups in client presentations, portfolios, websites, social media and advertising.\n- Use them for personal and commercial projects.\n\n## What you cannot do\n\n- Resell or redistribute the mockup files themselves.\n- Offer the mockups as part of a competing template library.\n\n## Questions\n\nIf your use case is not covered here, read more [about us](/about) or browse the [mockup library](/mockups) and check the licence shown on each mockup page.\n\n## FAQ\n\n### Do I need to credit the mockup?\n\nNo credit is required for images you create with a mockup.\n\n### Can I use a mockup for a client project?\n\nYes. Client work is covered, provided the mockup file itself is not handed over for redistribution.\n\n### Does the licence expire?\n\nNo. Images you created while the licence applied can stay in use.",
        ]);
    }
}
