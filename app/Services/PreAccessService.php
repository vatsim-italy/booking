<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PreAccessService
{
    /**
     * The CIDs that may book before the regular booking window opens.
     *
     * A list that can't be read is skipped, so an outage never blocks a login.
     *
     * @return Collection<int, int>
     */
    public function cids(): Collection
    {
        $indexUrl = config('services.preaccess.url');

        if (! $indexUrl) {
            return collect();
        }

        return $this->fetch($indexUrl)
            ->filter(fn (mixed $url): bool => is_string($url))
            ->flatMap(fn (string $url): Collection => $this->fetch($url))
            ->filter(fn (mixed $cid): bool => is_numeric($cid))
            ->map(fn (mixed $cid): int => (int) $cid)
            ->unique()
            ->values();
    }

    /**
     * @return Collection<int, mixed>
     */
    private function fetch(string $url): Collection
    {
        try {
            $list = Http::timeout(5)->acceptJson()->get($url)->throw()->json();
        } catch (Throwable $throwable) {
            Log::warning('Could not fetch pre-access list', ['url' => $url, 'error' => $throwable->getMessage()]);

            return collect();
        }

        return collect(is_array($list) ? array_values($list) : []);
    }
}
