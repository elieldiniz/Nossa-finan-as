<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Regra do casal: os dois leem, editam e apagam tudo do casal, sem distinção de dono (o dono só identifica de quem é o dado).
 */
class OwnedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->couple_id !== null;
    }

    public function view(User $user, Model $model): bool
    {
        return $user->couple_id !== null && $model->couple_id === $user->couple_id;
    }

    public function create(User $user): bool
    {
        return $user->couple_id !== null;
    }

    public function update(User $user, Model $model): bool
    {
        return $this->view($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->update($user, $model);
    }
}
