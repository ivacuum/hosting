<?php

namespace App\Domain\Life\Mcp\Tools;

use App\Domain\Life\Mcp\Output\TagOutput;
use App\Domain\Life\Models\Tag;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create-tag')]
#[Title('Create Tag')]
#[Description('Creates a new tag with bilingual titles. Use only when vision recognition finds a salient concept that is not present in the list-tags vocabulary. Returns the id of the created tag, which can then be passed to assign-tags. Rejects duplicates by title_ru or title_en.')]
#[IsDestructive(false)]
class CreateTagTool extends Tool
{
    public function handle(Request $request)
    {
        $validated = $request->validate([
            'title_ru' => ['required', 'string', 'max:50', Rule::unique(Tag::class, 'title_ru')],
            'title_en' => ['required', 'string', 'max:50', Rule::unique(Tag::class, 'title_en')],
        ], [
            'title_ru.unique' => 'A tag with this title_ru already exists. Call list-tags to find its id.',
            'title_en.unique' => 'A tag with this title_en already exists. Call list-tags to find its id.',
        ]);

        $tag = new Tag;
        $tag->title_en = $validated['title_en'];
        $tag->title_ru = $validated['title_ru'];
        $tag->save();

        logs()->info('mcp.tag_created', [
            'tag_id' => $tag->id,
            'title_ru' => $tag->title_ru,
            'title_en' => $tag->title_en,
        ]);

        return Response::structured(TagOutput::fromModel($tag));
    }

    #[\Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title_en' => $schema->string()
                ->description('English tag title.')
                ->required(),
            'title_ru' => $schema->string()
                ->description('Russian tag title.')
                ->required(),
        ];
    }

    #[\Override]
    public function outputSchema(JsonSchema $schema): array
    {
        return TagOutput::schema($schema);
    }
}
