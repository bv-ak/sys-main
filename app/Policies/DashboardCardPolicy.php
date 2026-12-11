<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\DashboardCard;
use App\Models\User;

/**
 * ダッシュボードカードの権限（管理者・マネージャーのみ）
 */
class DashboardCardPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, DashboardCard $card): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, DashboardCard $card): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, DashboardCard $card): bool
    {
        return $this->canManage($user);
    }

    /**
     * 一括削除は使わない（誤操作防止）
     */
    public function deleteAny(User $user): bool
    {
        return false;
    }

    /**
     * 管理者またはマネージャーか
     */
    private function canManage(User $user): bool
    {
        return $user->isAdmin() || $user->hasRole(UserRole::Manager);
    }
}
