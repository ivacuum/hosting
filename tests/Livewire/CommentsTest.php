<?php

namespace Tests\Livewire;

use App\Domain\LivewireEvent;
use App\Factory\CommentFactory;
use App\Factory\NewsFactory;
use App\Livewire\Comments;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CommentsTest extends TestCase
{
    use DatabaseTransactions;

    public function testRendersAndRefreshesWithoutSnapshottingComments(): void
    {
        $news = NewsFactory::new()->create();
        CommentFactory::new()->withNews($news)->withText('First published comment')->create();

        $component = \Livewire::test(Comments::class, ['model' => $news])
            ->assertSee('First published comment')
            ->assertSnapshotSetStrict('comments', null);

        CommentFactory::new()->withNews($news)->withText('Second published comment')->create();

        $component
            ->dispatch(LivewireEvent::RefreshComments->name)
            ->assertSee('Second published comment')
            ->assertSnapshotSetStrict('comments', null);
    }
}
