<?php

namespace Tests\Livewire;

use App\Domain\Wanikani\Factory\VocabularyFactory;
use App\Domain\Wanikani\Livewire\VocabularyList;
use App\Factory\UserFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class VocabularyListTest extends TestCase
{
    use DatabaseTransactions;

    public function testBurnAndResurrect(): void
    {
        $user = UserFactory::new()->create();
        $vocab = VocabularyFactory::new()->withLevel(99)->create();

        $component = \Livewire::actingAs($user)
            ->test(VocabularyList::class, ['level' => 99])
            ->assertSnapshotSetStrict('vocabularies', null)
            ->assertSnapshotSetStrict('burned', null);

        $component
            ->call('burn', $vocab->id)
            ->assertRenderSkipped()
            ->assertReturned(true);

        $this->assertSame($user->id, $vocab->burnable->user_id);

        $component
            ->call('burn', $vocab->id)
            ->assertRenderSkipped()
            ->assertReturned(false);

        $this->assertNull($vocab->fresh()->burnable);
    }

    public function testGuestCannotBurn(): void
    {
        $vocab = VocabularyFactory::new()->withLevel(99)->create();

        \Livewire::test(VocabularyList::class, ['level' => 99])
            ->call('burn', $vocab->id)
            ->assertForbidden();

        $this->assertNull($vocab->burnable);
    }

    public function testLevel(): void
    {
        VocabularyFactory::new()->withLevel(99)->create();

        $vocab = VocabularyFactory::new()->withLevel(99)->create();

        \Livewire::test(VocabularyList::class, ['level' => 99])
            ->assertSee($vocab->character);
    }
}
