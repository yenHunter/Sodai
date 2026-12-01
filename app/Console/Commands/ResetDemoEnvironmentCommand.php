<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\DemoEnvironment;
use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Console\Command;

/**
 * Put the demo back the way it looked on the first boot.
 *
 * A public demo is changed by every visitor: products get renamed, stock runs
 * out, orders are cancelled, the demo customer is deleted. `demo:clear` undoes
 * the seeded rows and `demo:seed` rebuilds them, and this command is the one
 * step a scheduler can call: it runs them in that order, then confirms the
 * catalog and the demo accounts actually came back.
 *
 * The check is the point. A cleared volume that failed to reseed is a worse
 * demo than one a visitor edited, so a partial reset exits non-zero instead of
 * reporting a successful night.
 *
 * Visitor-created rows — their own accounts, the orders they place, their
 * contact messages — are deliberately left alone: only the rows the seeder owns
 * are rebuilt, so a nightly job never removes something a stranger typed.
 */
class ResetDemoEnvironmentCommand extends Command
{
    protected $signature = 'demo:reset
        {--dry-run : Report what would be replaced without changing anything}
        {--force : Reset without asking for confirmation}';

    protected $description = 'Clear and reseed the demo catalog, restoring its products, orders and accounts';

    public function handle(): int
    {
        // The schedule entry is unconditional so `schedule:list` documents it
        // on every deployment; DEMO_MODE is what makes it a demo reset rather
        // than a command that could run against a real shop.
        if (! DemoEnvironment::enabled()) {
            $this->components->info('Demo mode is off — nothing to reset. Set DEMO_MODE=true (see docs/demo-mode.md).');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->call('demo:clear', ['--dry-run' => true, '--force' => true]);
            $this->components->info('A reset would then seed the catalog again. Nothing was reset.');

            return self::SUCCESS;
        }

        $database = (string) config('database.connections.'.config('database.default').'.database');

        if (! $this->option('force') && ! $this->confirm("Clear and reseed the demo catalog in \"{$database}\"?", false)) {
            $this->components->info('Nothing reset.');

            return self::SUCCESS;
        }

        if ($this->call('demo:clear', ['--force' => true]) !== self::SUCCESS) {
            $this->components->error('demo:clear failed, so the catalog was not reseeded. Run `php artisan demo:clear --force` and `php artisan demo:seed --force` by hand and read their output.');

            return self::FAILURE;
        }

        if ($this->call('demo:seed', ['--force' => true]) !== self::SUCCESS) {
            $this->components->error('The demo catalog was cleared but not reseeded. Check DEMO_MODE and SEED_DEMO_PASSWORD, then run `php artisan demo:seed --force`.');

            return self::FAILURE;
        }

        return $this->verify() ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Count what the seeder promises and refuse to call the night a success
     * when any of it is missing. Counts rather than a single "did anything
     * seed" check, because a run that restored the products but not the orders
     * would still look alive.
     */
    private function verify(): bool
    {
        $counts = [
            'products' => Product::whereIn('slug', DemoCatalogSeeder::productSlugs())->count(),
            'orders' => Order::whereIn('order_number', DemoCatalogSeeder::orderNumbers())->count(),
            'customers' => User::whereIn('email', DemoCatalogSeeder::customerEmails())->count(),
        ];

        $expected = [
            'products' => count(DemoCatalogSeeder::productSlugs()),
            'orders' => count(DemoCatalogSeeder::orderNumbers()),
            'customers' => count(DemoCatalogSeeder::customerEmails()),
        ];

        $missing = [];

        foreach ($expected as $label => $count) {
            if ($counts[$label] !== $count) {
                $missing[] = "{$label} {$counts[$label]}/{$count}";
            }
        }

        if (! Admin::where('email', DemoCatalogSeeder::ADMIN_EMAIL)->exists()) {
            $missing[] = 'demo admin account';
        }

        if ($missing !== []) {
            $this->components->error('The reset ran but the demo is incomplete ('.implode(', ', $missing).'). Do not share this deployment until `php artisan demo:seed --force` succeeds.');

            return false;
        }

        $this->components->info('Demo reset complete: '.$counts['products'].' products, '
            .$counts['orders'].' orders, '.$counts['customers'].' customers, and the demo admin account.');

        return true;
    }
}
