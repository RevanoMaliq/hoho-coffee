import { signal } from '@preact/signals-react';
import { api } from '../api';
import { read, write } from '../lib/storage';
import type { Member } from '../types';

const EMPTY: Member = { name: null, phone: null, windows: 0, rewards: 0, drinks: 0, hasOrdered: false, usedVouchers: [], stamps: [] };

export const member = signal<Member>(read<Member>('kartu', EMPTY));
/** Lampu yang baru menyala sejak kartu terakhir dibuka, untuk dianimasikan sekali. */
export const seenDrinks = signal(read<number>('kartu-dilihat', 0));

export async function loadMember() {
    try {
        member.value = await api.member();
        write('kartu', member.value);
    } catch {
        // Kartu terakhir tetap tampil saat tidak ada sinyal.
    }
}

export function markSeen() {
    seenDrinks.value = member.value.drinks;
    write('kartu-dilihat', member.value.drinks);
}
