<?php

namespace App\Http\Controllers;

use App\Menu;
use App\User;
use App\Models\LegacyRegistration;
use App\Models\RegistrationStatus;
use App\Services\SigedSchoolScope;
use Illuminate\Http\Request;

class SigedDocumentController extends Controller
{
    public function __construct(private SigedSchoolScope $scope) {}

    public static function allowed(User $user): bool
    {
        return !$user->isLibrary() && $user->can('view',578) && $user->can('modify',578);
    }

    private function eligible(User $user)
    {
        return LegacyRegistration::query()
            ->whereIn('ref_ref_cod_escola',$this->scope->query($user)->select('escola.cod_escola'))
            ->where('ano',now('America/Bahia')->year)
            ->where('ativo',1)->where('ultima_matricula',1)
            ->where('aprovado',RegistrationStatus::ONGOING)
            ->where(fn ($q)=>$q->where('dependencia',false)->orWhereNull('dependencia'))
            ->whereHas('student',fn ($q)=>$q->where('ativo',1))
            ->with('student.person','school.person','school.organization','grade','course');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless(self::allowed($user),403);
        $data = $request->validate(['school'=>'nullable|integer|min:1|max:2147483647','registration'=>'nullable|integer|min:1|max:2147483647']);
        $schools = $this->scope->query($user)->with('person','organization')->orderBy('cod_escola')->get();
        $school = $data['school'] ?? null;
        $registration = $data['registration'] ?? null;
        if ($school) abort_unless($schools->contains(fn ($s)=>(int)$s->getKey()===(int)$school),404);
        $rows = null;
        if ($school) {
            $rows = $this->eligible($user)->where('ref_ref_cod_escola',$school)
                ->when($registration,fn ($q)=>$q->whereKey($registration))
                ->orderBy('cod_matricula')->paginate(25)->withQueryString();
        }
        $menu = Menu::user($user);
        return response()->view('siged.documents-enrollment',compact('user','menu','schools','school','registration','rows'))->header('Cache-Control','private, no-store');
    }

    public function show(Request $request, int $registration)
    {
        $user = $request->user();
        abort_unless(self::allowed($user),403);
        $record = $this->eligible($user)->whereKey($registration)->firstOrFail();
        abort_unless($record->student?->person && $record->school?->name && $record->grade && $record->course,422);
        return response()->view('siged.documents-enrollment-print',compact('record'))
            ->header('Cache-Control','private, no-store')->header('X-Robots-Tag','noindex, nofollow')->header('Referrer-Policy','no-referrer');
    }
}
