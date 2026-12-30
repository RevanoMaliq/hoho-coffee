<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Stamp;
use App\Models\Voucher;
use App\Support\Device;
use Illuminate\Http\JsonResponse;

class MemberController extends Controller
{
    /** Kartu setia milik ponsel ini. Ponsel yang belum pernah memesan mendapat kartu kosong. */
    public function show(Device $device): JsonResponse
    {
        $member = $device->member() ?? new Member;

        return response()->json([
            'name' => $member->name, 'phone' => $member->phone, 'windows' => $member->windows, 'rewards' => $member->rewards, 'drinks' => $member->drinks, 'hasOrdered' => $member->hasOrdered(),
            'usedVouchers' => $member->exists ? Voucher::query()->whereNotNull('per_member')->whereIn('id', $member->orders()->whereNotNull('voucher_id')->where('status', '!=', 'batal')->select('voucher_id'))->get()
                ->filter(fn (Voucher $v) => $v->usedCount($member) >= $v->per_member)->pluck('code')->values()->all() : [],
            'stamps' => $member->exists ? $member->stamps()->latest('id')->limit(12)->get()->map(fn (Stamp $s) => ['windows' => $s->windows, 'rewards' => $s->rewards, 'note' => $s->note, 'at' => $s->created_at->toIso8601String()])->all() : [],
        ]);
    }
}
