<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // @tour('Judul', 'Penjelasan', urutan) → atribut data-tour untuk tur bantuan
        Blade::directive('tour', fn (string $args) => "<?php echo \\App\\Support\\Tour::attrs({$args}); ?>");
    }
}
