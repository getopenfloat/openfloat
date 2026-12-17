<?php

namespace App\Mcp\Tools;

use App\Models\Listing;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

abstract class PublicListingTool extends Tool
{
    final public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'listing_id' => ['required', 'integer', 'min:1'],
        ]);

        $listing = Listing::find($data['listing_id']);

        if (! $listing || Gate::denies('view', $listing)) {
            return Response::error('Listing not found or access denied.');
        }

        return Response::structured($this->details($listing));
    }

    abstract protected function details(Listing $listing): array;

    /**
     * Get the tool's input schema.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'listing_id' => $schema->integer()
                ->description('The unique identifier of the listing')
                ->min(1)
                ->required(),
        ];
    }
}
