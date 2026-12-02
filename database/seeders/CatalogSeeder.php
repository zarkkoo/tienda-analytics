<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        // Fotos descargadas con `php artisan products:fetch-images` (public/images/products)
        $manifestPath = public_path('images/products/credits.json');
        $images = file_exists($manifestPath) ? json_decode(file_get_contents($manifestPath), true) : [];

        $catalog = [
            'Electrónica' => [
                ['Auriculares inalámbricos Pulse', 'Sonora', 89.90],
                ['Altavoz Bluetooth Cubo', 'Sonora', 49.95],
                ['Smartwatch Vita 2', 'Kronos', 149.00],
                ['Teclado mecánico TKL', 'Keyforge', 79.50],
                ['Ratón ergonómico Arc', 'Keyforge', 39.90],
                ['Power bank 20.000 mAh', 'Voltia', 29.99],
            ],
            'Hogar' => [
                ['Lámpara de mesa Nórdica', 'Lumen', 54.00],
                ['Juego de sábanas de algodón', 'Dormia', 45.50],
                ['Cafetera de émbolo 1 L', 'Barista&Co', 24.90],
                ['Set de 3 macetas cerámicas', 'Verdea', 32.00],
                ['Manta de punto grueso', 'Dormia', 59.00],
                ['Difusor de aromas', 'Lumen', 27.50],
            ],
            'Deporte' => [
                ['Esterilla de yoga 6 mm', 'Asana', 29.90],
                ['Mancuernas ajustables 20 kg', 'IronFit', 119.00],
                ['Botella térmica 750 ml', 'Hydra', 19.95],
                ['Zapatillas running Ligero', 'Stride', 99.00],
                ['Comba de velocidad', 'IronFit', 12.50],
                ['Mochila de trail 15 L', 'Stride', 64.90],
            ],
            'Moda' => [
                ['Camiseta básica orgánica', 'Lino&Lana', 19.90],
                ['Sudadera con capucha', 'Lino&Lana', 44.90],
                ['Vaqueros rectos', 'Indigo', 59.90],
                ['Gorra de algodón', 'Indigo', 17.50],
                ['Bufanda de lana merino', 'Lino&Lana', 34.00],
                ['Calcetines pack de 5', 'Stride', 14.90],
            ],
            'Libros' => [
                ['Cocina mediterránea fácil', 'Editorial Faro', 22.00],
                ['Guía de senderismo del norte', 'Editorial Faro', 18.50],
                ['Programar en PHP desde cero', 'Código Abierto', 34.90],
                ['Novela: La casa del puerto', 'Letras Vivas', 19.90],
                ['Atlas ilustrado del cielo', 'Letras Vivas', 29.00],
                ['Cuaderno de bocetos A4', 'Papelia', 9.90],
            ],
            'Juguetes' => [
                ['Bloques de construcción 500 pzs', 'Mundo Juego', 39.90],
                ['Puzzle 1000 piezas Mapamundi', 'Mundo Juego', 21.50],
                ['Juego de mesa Exploradores', 'Tablero', 34.95],
                ['Peluche oso polar', 'Mimos', 24.00],
                ['Coche teledirigido Turbo', 'Mundo Juego', 49.90],
                ['Kit de ciencia: volcanes', 'Tablero', 27.90],
            ],
        ];

        foreach ($catalog as $categoryName => $products) {
            $category = Category::create([
                'name' => $categoryName,
                'slug' => Str::slug($categoryName),
                'description' => "Productos de {$categoryName}.",
            ]);

            foreach ($products as $i => [$name, $brand, $price]) {
                $slug = Str::slug($name);
                Product::create([
                    'category_id' => $category->id,
                    'name' => $name,
                    'slug' => $slug,
                    'brand' => $brand,
                    'description' => "{$name} de {$brand}. Un producto de calidad pensado para el día a día, con materiales duraderos y un diseño cuidado. Envío gratuito y devoluciones en 30 días.",
                    'price' => $price,
                    'stock' => $i === 5 ? 0 : fake()->numberBetween(3, 80),
                    ...($images[$slug] ?? ['image_url' => null]),
                    'rating' => fake()->randomFloat(1, 3.2, 5),
                    'is_active' => true,
                    'is_featured' => $i < 2,
                ]);
            }
        }
    }
}
