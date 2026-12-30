import type { BoardAction, BoardData, Catalog, Group, ItemInput, Member, Order, PlaceOrder } from '../types';

/** Semua yang bisa diminta aplikasi. Dijalankan server Laravel (http.ts) atau tiruannya di pratinjau (mock.ts). */
export interface Api {
    catalog(): Promise<Catalog>;
    table(token: string): Promise<{ token: string; name: string; store: string }>;
    member(): Promise<Member>;
    orders(): Promise<Order[]>;
    order(token: string): Promise<Order>;
    place(data: PlaceOrder): Promise<Order>;
    payDemo(token: string): Promise<Order>;
    dueDemo(token: string): Promise<Order>;
    cancel(token: string): Promise<Order>;
    feedback(token: string, data: { score: number; tags: string[]; message: string | null }): Promise<Order>;
    createGroup(data: { store: string; name: string; title: string | null }): Promise<Group>;
    group(token: string): Promise<Group>;
    joinGroup(token: string, name: string): Promise<Group>;
    fillGroup(token: string, items: ItemInput[], ready: boolean): Promise<Group>;
    lockGroup(token: string, locked: boolean): Promise<Group>;
    board(tokens: string[]): Promise<BoardData>;
    act(token: string, action: BoardAction, item?: number): Promise<void>;
}

/** Galat yang pesannya boleh langsung dibaca pembeli. */
export class ApiError extends Error {
    constructor(
        message: string,
        readonly status = 0,
        readonly fields: Record<string, string> = {},
    ) {
        super(message);
    }
}

export let api: Api;
export const setApi = (value: Api) => {
    api = value;
};
