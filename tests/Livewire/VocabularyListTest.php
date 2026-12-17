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

    public function testBurn(): void
    {
        $user = UserFactory::new()->create();
        $vocab = VocabularyFactory::new()->withLevel(99)->create();

        \Livewire::actingAs($user)
            ->test(VocabularyList::class, ['level' => 99])
            ->call('burn', $vocab->id);

        $this->assertSame($user->id, $vocab->burnable->user_id);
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

    public function testShowLabels(): void
    {
        VocabularyFactory::new()->withLevel(99)->create();

        $vocab = VocabularyFactory::new()->withLevel(99)->create();

        $this->be(UserFactory::new()->create());

        \Livewire::test(VocabularyList::class, ['level' => 99])
            ->toggle('showLabels')
            ->assertSee($vocab->character);
    }

    public function testShuffle(): void
    {
        VocabularyFactory::new()->withLevel(99)->create();

        $vocab = VocabularyFactory::new()->withLevel(99)->create();

        $this->be(UserFactory::new()->create());

        \Livewire::test(VocabularyList::class, ['level' => 99])
            ->call('shuffle')
            ->assertSee($vocab->character);
    }
}
