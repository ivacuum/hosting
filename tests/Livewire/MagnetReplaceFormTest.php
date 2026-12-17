<?php

namespace Tests\Livewire;

use App\Domain\Magnet\Action\UpdateMagnetAction;
use App\Domain\Magnet\Factory\MagnetFactory;
use App\Domain\Magnet\Livewire\MagnetReplaceForm;
use App\Domain\Magnet\Models\Magnet;
use App\Factory\UserFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MagnetReplaceFormTest extends TestCase
{
    use DatabaseTransactions;

    public function testRootCanReplaceMagnet(): void
    {
        $magnet = MagnetFactory::new()->create();
        $root = UserFactory::new()->root()->create();

        $this->mock(UpdateMagnetAction::class)
            ->expects('execute')
            ->withArgs(static fn (Magnet $target, int $topicId) => $target->is($magnet) && $topicId === 123456);

        \Livewire::actingAs($root)
            ->test(MagnetReplaceForm::class, ['magnet' => $magnet])
            ->set('input', 'https://rutracker.org/forum/viewtopic.php?t=123456')
            ->assertSet('input', 123456)
            ->call('submit')
            ->assertRedirect($magnet->wwwAcp());
    }
}
