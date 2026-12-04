<?php

namespace App\Services;

use App\User;
use App\Models\LegacySchool;

class SigedSchoolScope
{
    public function query(User $user)
    {
        $query = LegacySchool::query()->where('escola.ativo', 1);
        if ($user->isAdmin()) {
            return $query;
        }
        if ($user->isInstitutional() && (int) $user->ref_cod_instituicao > 0) {
            return $query->where('escola.ref_cod_instituicao', $user->ref_cod_instituicao);
        }
        if ($user->isSchooling()) {
            return $query->whereIn('escola.cod_escola', $user->schools()->pluck('pmieducar.escola.cod_escola'));
        }
        return $query->whereRaw('1 = 0');
    }
}
