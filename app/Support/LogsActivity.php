<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Trait pembantu untuk menghasilkan label dan nama modul aktivitas dari nama class model.
 */
trait LogsActivity
{
    /**
     * Mengembalikan label aktivitas yang mudah dibaca berdasarkan nama class model.
     */
    public function activityLabel(): string
    {
        return Str::of(class_basename(static::class))
            ->replace(['\\', '/'], ' ')
            ->replace('  ', ' ')
            ->trim()
            ->ucfirst();
    }

    /**
     * Mengembalikan nama modul aktivitas berdasarkan nama class model.
     */
    public function activityModule(): string
    {
        return Str::of(class_basename(static::class))
            ->replace(['\\', '/'], ' ')
            ->replace('  ', ' ')
            ->trim()
            ->ucfirst();
    }
}
