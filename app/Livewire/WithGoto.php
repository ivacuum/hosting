<?php

namespace App\Livewire;

use App\Action\SanitizeRelativeRedirectAction;
use Livewire\Attributes\Locked;

trait WithGoto
{
    #[Locked]
    public string|null $goto = null;

    public function mountWithGoto(SanitizeRelativeRedirectAction $sanitizeRelativeRedirect): void
    {
        $this->goto = $sanitizeRelativeRedirect->execute(request('goto'));
    }
}
