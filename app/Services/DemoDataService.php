<?php

namespace App\Services;

use App\Repositories\JsonStateRepository;

class DemoDataService
{
    public function __construct(private JsonStateRepository $repo) {}

    public function resetDemoData(): void
    {
        $this->repo->resetToEmpty();
    }

    public function loadDemoPreset(): void
    {
        $this->repo->resetToDemoPreset();
    }
}
