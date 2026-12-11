<?php

namespace App\Listeners;

use App\Events\DocumentRequested;
use App\Jobs\GenerateDocument;

class QueueDocumentGeneration
{
    public function handle(DocumentRequested $event): void
    {
        GenerateDocument::dispatch($event->documentId);
    }
}
