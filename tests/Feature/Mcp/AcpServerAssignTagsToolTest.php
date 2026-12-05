<?php

namespace Tests\Feature\Mcp;

use App\Domain\Life\Factory\PhotoFactory;
use App\Domain\Life\Factory\TagFactory;
use App\Domain\Life\Mcp\Tools\AssignTagsTool;
use App\Domain\Mcp\Servers\AcpServer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpServerAssignTagsToolTest extends TestCase
{
    use DatabaseTransactions;

    public function testAssignTagsAttachesNewTagsAndKeepsExistingOnes(): void
    {
        $bridge = TagFactory::new()->withTitle('phpunit мост', 'phpunit bridge')->create();
        $river = TagFactory::new()->withTitle('phpunit река', 'phpunit river')->create();
        $sunset = TagFactory::new()->withTitle('phpunit закат', 'phpunit sunset')->create();
        $photo = PhotoFactory::new()->withTrip()->create();
        $photo->tags()->attach([$bridge->id, $sunset->id]);

        AcpServer::tool(AssignTagsTool::class, [
            'photo_id' => $photo->id,
            'tag_ids' => [$sunset->id, $river->id],
        ])
            ->assertOk()
            ->assertName('assign-tags')
            ->assertStructuredContent(fn ($json) => $json
                ->where('photo_id', $photo->id)
                ->where('assigned', 1)
                ->where('already_present', 1)
                ->etc()
            );

        $this->assertEqualsCanonicalizing(
            [$bridge->id, $river->id, $sunset->id],
            $photo->tags()->pluck('tags.id')->all(),
        );
    }

    public function testAssignTagsRejectsUnknownPhoto(): void
    {
        $tag = TagFactory::new()->withTitle('phpunit закат', 'phpunit sunset')->create();

        AcpServer::tool(AssignTagsTool::class, [
            'photo_id' => 999_999_999,
            'tag_ids' => [$tag->id],
        ])
            ->assertHasErrors(['Photo id 999999999 not found.']);
    }

    public function testAssignTagsRejectsUnknownTagIds(): void
    {
        $photo = PhotoFactory::new()->withTrip()->create();

        AcpServer::tool(AssignTagsTool::class, [
            'photo_id' => $photo->id,
            'tag_ids' => [999_999_999],
        ])
            ->assertHasErrors(['Unknown tag ids: 999999999. Call list-tags first.']);
    }
}
