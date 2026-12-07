<?php

namespace App\Observers;

use App\Models\EntityRevision;

class EntityRevisionObserver
{
    /**
     * Handle the EntityRevision "created" event.
     */
    public function created(EntityRevision $revision): void
    {
        $user = $revision->user;         

        if ($user?->needsCommunityTerms()) {
            $user->forceFill(['community_terms_accepted_at' => now()])->save();
        }
    }

    /**
     * Handle the EntityRevision "updated" event.
     */
    public function updated(EntityRevision $entityRevision): void
    {
        //
    }

    /**
     * Handle the EntityRevision "deleted" event.
     */
    public function deleted(EntityRevision $entityRevision): void
    {
        //
    }

    /**
     * Handle the EntityRevision "restored" event.
     */
    public function restored(EntityRevision $entityRevision): void
    {
        //
    }

    /**
     * Handle the EntityRevision "force deleted" event.
     */
    public function forceDeleted(EntityRevision $entityRevision): void
    {
        //
    }
}
