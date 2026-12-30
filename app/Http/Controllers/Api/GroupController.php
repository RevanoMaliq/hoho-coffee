<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GroupMember;
use App\Models\GroupOrder;
use App\Models\Store;
use App\Services\GroupOrders;
use App\Support\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GroupController extends Controller
{
    public function __construct(private readonly GroupOrders $groups, private readonly Device $device) {}

    public function store(Request $request): JsonResponse
    {
        abort_if($this->device->keyHash() === null, 422, 'Peramban ini tidak mengizinkan penyimpanan data.');
        $data = $request->validate([
            'store' => ['required', Rule::exists(Store::class, 'slug')->where('is_active', true)],
            'name' => ['required', 'string', 'min:2', 'max:40'],
            'title' => ['nullable', 'string', 'max:60'],
        ], attributes: ['name' => 'nama', 'title' => 'nama acara', 'store' => 'gerai']);
        $group = $this->groups->create(Store::query()->where('slug', $data['store'])->firstOrFail(), $data['name'], $this->device->keyHash(), $data['title'] ?? "Pesan bareng {$data['name']}");

        return $this->reply($group, 201);
    }

    public function show(GroupOrder $group): JsonResponse
    {
        return $this->reply($group);
    }

    public function join(Request $request, GroupOrder $group): JsonResponse
    {
        abort_if($this->device->keyHash() === null, 422, 'Peramban ini tidak mengizinkan penyimpanan data.');
        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:40']], attributes: ['name' => 'nama']);
        $this->groups->join($group, $data['name'], $this->device->keyHash());

        return $this->reply($group);
    }

    public function fill(Request $request, GroupOrder $group): JsonResponse
    {
        $data = $request->validate([
            'items' => ['present', 'array', 'max:'.config('hoho.max_lines')],
            'items.*.product' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.config('hoho.max_quantity')],
            'items.*.options' => ['array', 'max:20'],
            'items.*.options.*' => ['integer'],
            'items.*.note' => ['nullable', 'string', 'max:120'],
            'ready' => ['boolean'],
        ]);
        $this->groups->fill($group, $this->me($group), $data['items'], (bool) ($data['ready'] ?? false));

        return $this->reply($group);
    }

    /** Pembuatnya mengunci pilihan sebelum membayar, atau membukanya lagi. */
    public function lock(Request $request, GroupOrder $group): JsonResponse
    {
        abort_unless($this->me($group)->is_host, 403, 'Hanya pembuatnya yang bisa mengunci pesanan ini.');
        abort_if($group->status === GroupOrder::DIPESAN, 422, 'Pesan bareng ini sudah dipesan.');
        $group->update(['status' => $request->boolean('locked') ? GroupOrder::TERKUNCI : GroupOrder::TERBUKA]);

        return $this->reply($group);
    }

    private function me(GroupOrder $group): GroupMember
    {
        return $group->members()->where('key_hash', $this->device->keyHash())->firstOr(fn () => abort(403, 'Kamu belum ikut pesan bareng ini.'));
    }

    private function reply(GroupOrder $group, int $status = 200): JsonResponse
    {
        return response()->json($this->groups->view($group->fresh(), $this->device->keyHash()), $status);
    }
}
