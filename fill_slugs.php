<?php
ini_set('memory_limit', '-1');
// One-off: back-fill slugs for existing companies that have none
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$filled = 0;

\DB::table('companies')
    ->where(function($q){ $q->whereNull('slug')->orWhere('slug',''); })
    ->orderBy('id')
    ->each(function ($r) use (&$filled) {
        $base   = \Illuminate\Support\Str::slug($r->company_name ?? 'company');
        $suffix = preg_replace('/\D/', '', $r->organization_number ?? '');
        $slug   = $suffix ? $base . '-' . $suffix : $base;

        $exists = \DB::table('companies')
            ->where('slug', $slug)
            ->where('id', '!=', $r->id)
            ->exists();

        if ($exists) {
            $slug .= '-' . $r->id;
        }

        \DB::table('companies')->where('id', $r->id)->update(['slug' => $slug]);
        $filled++;
    }, 500);

echo "Filled {$filled} slugs.\n";
