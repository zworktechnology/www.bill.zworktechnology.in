<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The branch a user is working in. Their saved choice is used while that
 * branch is active; otherwise it falls back to the first active branch.
 * Resolved once per request.
 */
class CurrentBranch
{
    private ?Branch $resolved = null;

    private bool $done = false;

    /** Branches the user may switch to. */
    public function available(User $user): Collection
    {
        return Branch::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code', 'city']);
    }

    public function get(User $user): ?Branch
    {
        if ($this->done) {
            return $this->resolved;
        }

        $this->done = true;

        $saved = $user->current_branch_id
            ? Branch::where('is_active', true)->find($user->current_branch_id)
            : null;

        return $this->resolved = $saved ?? Branch::where('is_active', true)->orderBy('name')->first();
    }

    public function switch(User $user, Branch $branch): void
    {
        $user->forceFill(['current_branch_id' => $branch->id])->save();
        $this->resolved = $branch;
        $this->done = true;
    }
}
