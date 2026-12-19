<?php

namespace Tests\Feature;

use App\Factory\CommentFactory;
use App\Factory\IssueFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AcpIssuesTest extends TestCase
{
    use BeAdmin;
    use DatabaseTransactions;

    public function testDestroy(): void
    {
        $issue = IssueFactory::new()->withUser()->create();
        $comment = CommentFactory::new()->withIssue($issue)->create();

        $this->delete("acp/issues/{$issue->id}")
            ->assertOk();

        $this->assertDatabaseMissing('issues', ['id' => $issue->id]);
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }
}
