<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('the storefront is available to visitors', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Nos produits')
        ->assertDontSee('hero-arrow-prev')
        ->assertDontSee('hero-arrow-next');
});

test('the home catalogue paginates all active products by fifteen', function () {
    $categoryId = DB::table('categories')->insertGetId([
        'name' => 'Catalogue pagination',
        'is_active' => true,
    ]);
    $adminUser = User::factory()->create(['role' => 'ADMINISTRATEUR']);
    $administratorId = DB::table('administrators')->insertGetId([
        'user_id' => $adminUser->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach (range(1, 16) as $number) {
        $productName = match ($number) {
            1 => 'Premier produit du catalogue',
            16 => 'Dernier produit du catalogue',
            default => 'Produit catalogue '.$number,
        };

        DB::table('products')->insert([
            'category_id' => $categoryId,
            'created_by_admin_id' => $administratorId,
            'name' => $productName,
            'slug' => 'produit-catalogue-'.$number,
            'description' => 'Produit de test pour la pagination.',
            'price' => 1000,
            'stock' => 5,
            'alert_threshold' => 1,
            'status' => 'ACTIF',
            'created_at' => now()->addMinutes($number),
            'updated_at' => now()->addMinutes($number),
        ]);
    }

    DB::table('products')->insert([
        'category_id' => $categoryId,
        'created_by_admin_id' => $administratorId,
        'name' => 'Produit inactif',
        'slug' => 'produit-inactif-pagination',
        'description' => 'Ce produit ne doit pas apparaître.',
        'price' => 1000,
        'stock' => 5,
        'alert_threshold' => 1,
        'status' => 'INACTIF',
        'created_at' => now()->addHour(),
        'updated_at' => now()->addHour(),
    ]);

    $firstPage = $this->get(route('home'))
        ->assertOk()
        ->assertSee('Tous nos produits')
        ->assertSee('Affichage de 1 à 15 sur 16 produits')
        ->assertSee('Page 1 sur 2')
        ->assertSee('Dernier produit du catalogue')
        ->assertDontSee('Premier produit du catalogue')
        ->assertDontSee('Produit inactif');

    expect(substr_count($firstPage->getContent(), 'class="product-card"'))->toBe(15);

    $secondPage = $this->get(route('home', ['page' => 2]))
        ->assertOk()
        ->assertSee('Affichage de 16 à 16 sur 16 produits')
        ->assertSee('Premier produit du catalogue')
        ->assertDontSee('Dernier produit du catalogue')
        ->assertDontSee('Produit inactif');

    expect(substr_count($secondPage->getContent(), 'class="product-card"'))->toBe(1);
});

test('product colors are rendered as accessible color swatches', function () {
    $product = new Product([
        'available_colors' => ['Rose', 'Noir', 'Bleu foncé', 'Bleue pétrole'],
    ]);

    $html = view('partials.variant-picker', ['product' => $product])->render();

    expect($html)
        ->toContain('aria-label="Rose"')
        ->toContain('aria-label="Noir"')
        ->toContain('<span class="swatch-name">Rose</span>')
        ->toContain('aria-label="Bleu foncé"')
        ->toContain('aria-label="Bleue pétrole"')
        ->toContain('background:#d98ba3;')
        ->toContain('background:#1a1a1a;')
        ->toContain('background:#17345c;')
        ->toContain('background:#168f9a;');
});

test('guests are redirected to login when they want to buy a product', function () {
    $categoryId = DB::table('categories')->insertGetId([
        'name' => 'Test',
        'is_active' => true,
    ]);
    $user = User::factory()->create();
    $administratorId = DB::table('administrators')->insertGetId([
        'user_id' => $user->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $productId = DB::table('products')->insertGetId([
        'category_id' => $categoryId,
        'created_by_admin_id' => $administratorId,
        'name' => 'Produit test',
        'slug' => 'produit-test',
        'description' => 'Description test',
        'price' => 19.90,
        'stock' => 3,
        'alert_threshold' => 1,
        'status' => 'ACTIF',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->get(route('products.purchase', $productId))
        ->assertRedirect(route('login'))
        ->assertSessionHas('url.intended', route('products.purchase', $productId));
});
