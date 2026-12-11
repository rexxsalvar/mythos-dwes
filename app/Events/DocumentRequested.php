<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class DocumentRequested implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly int $documentId) {}
}
