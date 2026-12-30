<?php

namespace App\Services;

use App\Models\GroupMember;
use App\Models\GroupOrder;
use App\Models\Store;
use Illuminate\Validation\ValidationException;

/** Pesan bareng: setiap orang mengisi bagiannya sendiri, lalu pembuatnya membayar semuanya. */
class GroupOrders
{
    public const MAX_MEMBERS = 20;

    public function __construct(private readonly Basket $basket) {}

    public function create(Store $store, string $hostName, string $keyHash, string $title): GroupOrder
    {
        $group = GroupOrder::create(['store_id' => $store->id, 'title' => $title, 'status' => GroupOrder::TERBUKA]);
        $group->members()->create(['key_hash' => $keyHash, 'name' => $hostName, 'is_host' => true, 'items' => []]);

        return $group;
    }

    public function join(GroupOrder $group, string $name, string $keyHash): GroupMember
    {
        $this->ensureOpen($group);
        $member = $group->members()->where('key_hash', $keyHash)->first();
        if (! $member && $group->members()->count() >= self::MAX_MEMBERS) {
            throw ValidationException::withMessages(['name' => 'Pesan bareng ini sudah penuh.']);
        }

        return $member ? tap($member)->update(['name' => $name]) : $group->members()->create(['key_hash' => $keyHash, 'name' => $name, 'items' => []]);
    }

    /** @param list<array<string, mixed>> $items */
    public function fill(GroupOrder $group, GroupMember $member, array $items, bool $ready): void
    {
        $this->ensureOpen($group);
        $member->update(['items' => array_values($items), 'is_ready' => $ready && $items !== []]);
    }

    /** @return array<string, mixed> */
    public function view(GroupOrder $group, ?string $keyHash): array
    {
        $group->loadMissing('store', 'members', 'order');

        return [
            'token' => $group->token, 'title' => $group->title, 'store' => $group->store->slug, 'status' => $group->status, 'order' => $group->order?->token,
            'members' => $group->members->map(function (GroupMember $member) use ($group, $keyHash) {
                $lines = $this->basket->resolve($member->items ?? [], $group->store)['lines'];

                return [
                    'id' => $member->id, 'name' => $member->name, 'host' => $member->is_host, 'ready' => $member->is_ready, 'me' => $keyHash !== null && $member->key_hash === $keyHash,
                    'items' => $member->items ?? [], 'total' => (int) $lines->sum(fn (Line $line) => $line->subtotal()),
                ];
            })->all(),
        ];
    }

    private function ensureOpen(GroupOrder $group): void
    {
        if ($group->status !== GroupOrder::TERBUKA) {
            throw ValidationException::withMessages(['status' => $group->status === GroupOrder::DIPESAN ? 'Pesan bareng ini sudah dipesan.' : 'Pesan bareng ini sudah dikunci untuk dibayar.']);
        }
    }
}
