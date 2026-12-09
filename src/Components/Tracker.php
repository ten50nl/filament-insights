<?php

namespace Ten50\Insights\Components;

use Illuminate\View\Component;

class Tracker extends Component
{
    public function __construct(public ?string $websiteId = null) {}

    public function shouldRender(): bool
    {
        return (bool) config('insights.enabled') && filled($this->resolvedId());
    }

    public function resolvedId(): ?string
    {
        return filled($this->websiteId) ? $this->websiteId : config('insights.website_id');
    }

    public function render()
    {
        return view('insights::components.tracker', [
            'id' => $this->resolvedId(),
            'path' => rtrim((string) config('insights.path', '/_insights'), '/'),
        ]);
    }
}
