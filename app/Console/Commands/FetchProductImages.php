<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Busca en Openverse (imágenes con licencia Creative Commons) una foto acorde
 * al nombre de cada producto, la descarga a public/images/products y guarda el crédito.
 */
class FetchProductImages extends Command
{
    protected $signature = 'products:fetch-images
        {--force : Vuelve a descargar aunque el producto ya tenga imagen local}
        {--product= : Slug de un único producto}
        {--query= : Búsqueda personalizada (con --product)}
        {--preview : Guarda los primeros candidatos en storage/app/candidates para elegir}
        {--pick=0 : Índice del candidato a usar (ver --preview)}';

    protected $description = 'Descarga imágenes relacionadas con el nombre de cada producto';

    /** Búsqueda (en inglés, da mejores resultados) para cada producto del catálogo de ejemplo. */
    public const QUERIES = [
        'auriculares-inalambricos-pulse' => 'wireless headphones',
        'altavoz-bluetooth-cubo' => 'portable bluetooth speaker',
        'smartwatch-vita-2' => 'smartwatch',
        'teclado-mecanico-tkl' => 'mechanical keyboard',
        'raton-ergonomico-arc' => 'computer mouse',
        'power-bank-20000-mah' => 'powerbank usb',
        'lampara-de-mesa-nordica' => 'desk lamp',
        'juego-de-sabanas-de-algodon' => 'bed sheets',
        'cafetera-de-embolo-1-l' => 'french press coffee',
        'set-de-3-macetas-ceramicas' => 'flower pots',
        'manta-de-punto-grueso' => 'knitted blanket',
        'difusor-de-aromas' => 'aroma diffuser',
        'esterilla-de-yoga-6-mm' => 'yoga mat',
        'mancuernas-ajustables-20-kg' => 'dumbbells',
        'botella-termica-750-ml' => 'water bottle',
        'zapatillas-running-ligero' => 'running shoes',
        'comba-de-velocidad' => 'jump rope',
        'mochila-de-trail-15-l' => 'hiking backpack',
        'camiseta-basica-organica' => 'white t-shirt',
        'sudadera-con-capucha' => 'hoodie',
        'vaqueros-rectos' => 'blue jeans',
        'gorra-de-algodon' => 'baseball cap',
        'bufanda-de-lana-merino' => 'wool scarf',
        'calcetines-pack-de-5' => 'socks',
        'cocina-mediterranea-facil' => 'cookbook',
        'guia-de-senderismo-del-norte' => 'hiking trail',
        'programar-en-php-desde-cero' => 'programming code',
        'novela-la-casa-del-puerto' => 'harbour houses',
        'atlas-ilustrado-del-cielo' => 'night sky stars',
        'cuaderno-de-bocetos-a4' => 'sketchbook',
        'bloques-de-construccion-500-pzs' => 'building blocks toy',
        'puzzle-1000-piezas-mapamundi' => 'jigsaw puzzle',
        'juego-de-mesa-exploradores' => 'board game',
        'peluche-oso-polar' => 'polar bear plush',
        'coche-teledirigido-turbo' => 'remote control car',
        'kit-de-ciencia-volcanes' => 'volcano experiment',
    ];

    public function handle(): int
    {
        $dir = public_path('images/products');
        File::ensureDirectoryExists($dir);

        $products = Product::query()
            ->when($this->option('product'), fn ($q, $slug) => $q->where('slug', $slug))
            ->get();

        foreach ($products as $product) {
            if (! $this->option('force') && ! $this->option('preview') && ! $this->option('query') && str_starts_with((string) $product->image_url, '/images/products/')) {
                continue;
            }

            $query = $this->option('query') ?: (self::QUERIES[$product->slug] ?? $product->name);

            if ($this->option('preview')) {
                $this->preview($product, $query);

                continue;
            }

            try {
                $result = null;
                $image = null;
                foreach (array_slice($this->search($query), (int) $this->option('pick')) as $candidate) {
                    $response = Http::timeout(30)->get($candidate['thumbnail']);
                    if ($response->successful() && strlen($response->body()) > 5000) {
                        [$result, $image] = [$candidate, $response->body()];
                        break;
                    }
                }

                if (! $result) {
                    $this->warn("Sin resultados para «{$product->name}» ({$query})");

                    continue;
                }

                File::put("{$dir}/{$product->slug}.jpg", $image);

                $credit = [
                    'image_url' => "/images/products/{$product->slug}.jpg",
                    'image_credit' => trim(($result['creator'] ?? 'Autor desconocido').' · '.strtoupper('CC '.$result['license']).' '.($result['license_version'] ?? '')),
                    'image_source_url' => $result['foreign_landing_url'] ?? $result['url'],
                ];
                $product->update($credit);

                // Manifiesto para que el seeder reutilice las fotos sin volver a descargarlas
                $manifest = File::exists("{$dir}/credits.json") ? json_decode(File::get("{$dir}/credits.json"), true) : [];
                $manifest[$product->slug] = $credit;
                File::put("{$dir}/credits.json", json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

                $this->line("✓ {$product->name} ← {$result['title']}");
                usleep(400_000); // no saturar la API pública
            } catch (Throwable $e) {
                $this->error("✗ {$product->name}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }

    private function preview(Product $product, string $query): void
    {
        $dir = storage_path('app/candidates');
        File::ensureDirectoryExists($dir);

        foreach (array_slice($this->search($query), 0, 8) as $i => $candidate) {
            $response = Http::timeout(30)->get($candidate['thumbnail']);
            if ($response->successful()) {
                File::put("{$dir}/{$product->slug}-{$i}.jpg", $response->body());
                $this->line("[{$i}] {$candidate['title']}");
            }
        }
    }

    /**
     * Devuelve candidatos ordenados por relevancia: cuántas palabras de la búsqueda
     * aparecen en el título (doble peso) y en las etiquetas de la foto.
     */
    private function search(string $query): array
    {
        $results = Http::timeout(30)->retry(2, 1000)
            ->get('https://api.openverse.org/v1/images/', [
                'q' => $query,
                'license_type' => 'commercial',
                'mature' => 'false',
                'page_size' => 20,
            ])
            ->throw()
            ->json('results', []);

        $words = collect(preg_split('/\s+/', mb_strtolower($query)))->filter(fn ($w) => mb_strlen($w) > 2);

        return collect($results)
            ->filter(fn ($r) => ($r['width'] ?? 0) >= 500 && ($r['width'] ?? 0) >= ($r['height'] ?? 0) * 0.9)
            ->map(function ($r) use ($words) {
                $title = mb_strtolower($r['title'] ?? '');
                $tags = mb_strtolower(collect($r['tags'] ?? [])->pluck('name')->implode(' '));
                $inTitle = $words->filter(fn ($w) => str_contains($title, $w))->count();
                $inTags = $words->filter(fn ($w) => str_contains($tags, $w))->count();
                $r['_score'] = $inTitle * 2 + $inTags - (mb_strlen($title) > 80 ? 1 : 0);

                return $r;
            })
            ->filter(fn ($r) => $r['_score'] >= $words->count()) // al menos coincide lo esencial
            ->sortByDesc('_score')
            ->values()
            ->all();
    }
}
