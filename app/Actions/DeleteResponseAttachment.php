<?php

namespace App\Actions;

use App\Models\Participant;
use App\Models\ResponseAttachment;

class DeleteResponseAttachment
{
    public function __invoke(Participant $participant, ResponseAttachment $attachment): void
    {
        $attachment->loadMissing('response');

        abort_unless(
            (int) $attachment->response->participant_id === (int) $participant->id,
            403,
        );

        $attachment->delete();
    }
}
