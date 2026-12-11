<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\FormLog;
use App\Models\User;

/**
 * フォームログの権限（閲覧は管理者・マネージャー・オペレーター。作成・編集・削除は誰も不可）
 */
class FormLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, FormLog $formLog): bool
    {
        return $this->canView($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, FormLog $formLog): bool
    {
        return false;
    }

    public function delete(User $user, FormLog $formLog): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, FormLog $formLog): bool
    {
        return false;
    }

    public function forceDelete(User $user, FormLog $formLog): bool
    {
        return false;
    }

    /**
     * 閲覧できるロール（閲覧のみ＝viewer は不可）
     */
    private function canView(User $user): bool
    {
        return in_array($user->role, [
            UserRole::Admin,
            UserRole::Manager,
            UserRole::Operator,
        ], true);
    }
}
