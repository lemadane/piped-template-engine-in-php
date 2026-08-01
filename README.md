# PTE-PHP (Piped Template Engine for PHP)

PTE-PHP is a production-ready, pure-PHP 8.3+ implementation of the Piped Template Engine (PTE). It compiles pipe-syntax templates (`.pte`) into native PHP scripts, providing sub-millisecond execution times, robust security, and seamless bridges for major PHP frameworks.

---

## Key Features

- **Pure PHP 8.3+ Engine**: Written entirely in PHP. No C extensions, Rust, FFI, or external binaries required. Portable across Linux, macOS, and Windows.
- **Pipe Directives Syntax**: Clean directive syntax (`|if condition|`, `|each item in items|`, `|for i from 1 to 10 step 2|`, `|switch|`, `|case|`, `|default|`, etc.).
- **High-Performance Compilation**: Compiles `.pte` templates to cached native PHP closures executing over 22,000 operations per second.
- **Layouts, Includes and Components**: First-class template inheritance (`|layout|`, `|section|`, `|yield|`), partial inclusions (`|include|`), components with slots (`|component|`, `|slot|`), and reusable macros (`|macro|`, `|call|`).
- **Modern Web Abstractions**: Built-in directives for HTMX (`|htmx|`, `|htmx-get|`), Alpine.js (`|alpine|`, `|alpine-data|`, `|alpine-click|`), PWA meta tags (`|pwa|`), and HTML minification (`|minify|`).
- **Resilient Error Recovery**: Catch runtime exceptions gracefully using `|attempt| ... |recover as err| ... |/attempt|`.
- **Framework Bridges**: Native integrations for Laravel, Symfony, CodeIgniter 4, and Yii 2.
- **CLI Tool**: Command-line tool (`bin/pte`) for compiling templates and clearing cache.

---

## Installation

Install via Composer:

```bash
composer require ptephp/core
```

For framework integrations:

```bash
# Laravel Bridge
composer require ptephp/bridge-laravel

# Symfony Bridge
composer require ptephp/bridge-symfony

# CodeIgniter 4 Bridge
composer require ptephp/bridge-codeigniter

# Yii 2 Bridge
composer require ptephp/bridge-yii
```

---

## Basic Usage

```php
use PtePhp\Engine\PteEngine;

$engine = new PteEngine([
    'template_path' => __DIR__ . '/templates',
    'cache_path' => __DIR__ . '/cache',
    'auto_reload' => true,
]);

// Render template with context data
$html = $engine->render('welcome', [
    'user' => ['name' => 'Alice', 'role' => 'admin'],
    'items' => ['Laptop', 'Keyboard', 'Mouse'],
]);

echo $html;
```

### Template Example (`templates/welcome.pte`)

```pte
|layout "base"|

|section "title"|Dashboard - |user.name||/section|

|section "content"|
  <h1>Welcome back, |user.name|!</h1>
  
  |if user.role == "admin"|
    <div class="badge">Administrator</div>
  |/if|

  <h2>Your Items:</h2>
  <ul>
    |each item in items|
      <li>|item|</li>
    |else|
      <li>No items found.</li>
    |/each|
  </ul>

  |component "card" with {"title": "Quick Stats"}|
    <p>System status: Active</p>
  |/component|
|/section|
```

---

## Framework Integration

### Laravel

Register `PteServiceProvider` in `config/app.php` or allow auto-discovery. Render views using standard Laravel view helper:

```php
return view('dashboard', ['user' => $user]);
```

Artisan CLI commands:
```bash
php artisan pte:cache
php artisan pte:clear
```

### Symfony

Register `PteBundle` in `config/bundles.php`. Inject `PteEngine` into your controller:

```php
use PtePhp\Engine\PteEngine;
use Symfony\Component\HttpFoundation\Response;

public function index(PteEngine $pte): Response
{
    return new Response($pte->render('home', ['title' => 'Symfony']));
}
```

Console CLI commands:
```bash
php bin/console pte:cache
php bin/console pte:clear
```

### CodeIgniter 4

Use the `pte_view()` helper or `PteServices::pte()`:

```php
echo pte_view('home', ['title' => 'CodeIgniter']);
```

Spark CLI commands:
```bash
php spark pte:cache
php spark pte:clear
```

### Yii 2

Configure `ViewRenderer` in `config/web.php`:

```php
'components' => [
    'view' => [
        'renderers' => [
            'pte' => [
                'class' => 'PtePhp\BridgeYii\ViewRenderer',
            ],
        ],
    ],
],
```

Yii Console CLI commands:
```bash
php yii pte-cache/precompile
php yii pte-cache/clear
```

---

## CLI Usage

The package includes a standalone CLI binary:

```bash
# Precompile all templates in directory
bin/pte compile --template-path=templates --cache-path=cache

# Clear compiled template cache
bin/pte cache:clear --cache-path=cache
```

---

## Benchmarks

Run benchmarks using PHP 8.3+:

```bash
php benchmarks/benchmark.php
```

Sample Benchmark Results:
- **Cached Render (Simple)**: ~22,100 ops/sec (0.045 ms/op)
- **Component & Slot Rendering**: ~12,200 ops/sec (0.081 ms/op)
- **Cold Compilation**: ~3,700 ops/sec (0.268 ms/op)

---

## Testing

Run the PHPUnit test suite:

```bash
vendor/bin/phpunit
```

---

## License

This project is licensed under the MIT License.
