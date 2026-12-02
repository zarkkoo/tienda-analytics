# Tienda Analytics (Laravel 13 + Filament 5)

Tienda online básica con analíticas de todo el recorrido de compra y panel de administración.

## Puesta en marcha (Laravel Herd)

    composer install
    npm install && npm run build
    php artisan migrate:fresh --seed

- Tienda: http://tienda-analytics.test
- Panel: http://tienda-analytics.test/admin

| Usuario | Email | Contraseña |
|---|---|---|
| Administrador | admin@tienda.test | password |
| Cliente | cliente@tienda.test | password |

El seeder crea 36 productos en 6 categorías, 25 clientes y 30 días de actividad simulada (≈17.000 eventos y >100 pedidos), así que el panel ya muestra datos desde el principio.

## Modelos

- **User**: registro, login, edición de datos y contraseña, borrado de cuenta (`is_admin` da acceso a /admin).
- **Category / Product**: catálogo con buscador, categorías y filtros (marca, precio, valoración, stock y orden).
- **Cart / CartItem**: un carrito por usuario.
- **Order / OrderItem**: líneas compradas con el precio de ese momento y estado de envío (`App\Enums\OrderStatus`: pendiente → pagado → preparando → enviado → entregado / cancelado).
- **Analytic**: eventos identificados por una `key` (ver constantes en `App\Models\Analytic`). Se registran con `App\Services\Analytics::track()`.
- **ExceptionLog**: todas las excepciones reportables se guardan en `bootstrap/app.php`. Se llama así para no chocar con `\Exception`.

## Embudo de producto

`product.impression` → `product.click` → `product.view` → `cart.add` → (`cart.view`) → `checkout.start` → `product.purchase`

También se registran búsquedas, filtros, cambios y borrados del carrito, pedidos, cambios de estado de envío y eventos de usuario (alta, login, login fallido, logout, actualización y borrado).

## Panel (Filament)

- **Dashboard**: filtros de fecha y producto, KPIs, embudo, evolución diaria, pedidos por estado, búsquedas más frecuentes, embudo por producto y últimos errores.
- **Recursos**: Pedidos (cambio de estado y seguimiento), Usuarios, Productos (con su embudo histórico), Categorías, Eventos de analítica (filtros por key, producto, usuario y fecha) y Errores (resolver o reabrir, más un botón para generar un error de prueba).

## Imágenes de producto

Las fotos están en `public/images/products` (con licencia Creative Commons, de Openverse). Los créditos se guardan en `credits.json`, se muestran en la ficha de cada producto y el seeder los reutiliza.

    php artisan products:fetch-images                                    # descarga las que falten
    php artisan products:fetch-images --product=slug --query="..." --preview   # ver 8 candidatos
    php artisan products:fetch-images --product=slug --query="..." --pick=3    # usar el candidato 3

## Tests

    php artisan test
