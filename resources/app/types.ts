/* Bentuk data yang dikirim server. Pasangannya di App\Services\Catalog dan App\Services\OrderView. */

export type Method = 'ambil' | 'antar' | 'meja';
export type Payment = 'qris' | 'kasir';
export type Status = 'menunggu_bayar' | 'diterima' | 'diracik' | 'siap' | 'diantar' | 'selesai' | 'batal';
export type TasteKey = 'kopi' | 'manis' | 'susu' | 'segar';
export type Taste = Record<TasteKey, number>;

export type Store = {
    id: number;
    slug: string;
    name: string;
    area: string | null;
    address: string;
    landmark: string | null;
    phone: string | null;
    phoneText: string | null;
    lat: number | null;
    lng: number | null;
    mapsUrl: string | null;
    grabUrl: string | null;
    gofoodUrl: string | null;
    features: string[];
    rating: { value: number; count: number; source: string } | null;
    /** Senin sampai Minggu: menit buka dan tutup sejak tengah malam. Lebih dari 1440 berarti lewat tengah malam. */
    week: ([number, number] | null)[];
    hours: { days: string; text: string }[];
    closures: string[];
    pausedUntil: string | null;
    bars: number;
    drinksAhead: number;
    delivery: boolean;
    dineIn: boolean;
    tables: number;
    stops: number[];
    note: string | null;
};

export type Category = { id: number; slug: string; name: string };

export type Product = {
    id: number;
    slug: string;
    name: string;
    description: string | null;
    price: number;
    priceSource: 'gerai' | 'gofood-2023' | 'ulasan' | 'perkiraan';
    category: number;
    kind: 'minuman' | 'makanan';
    art: string | null;
    photo: string | null;
    tags: string[];
    taste: Taste | null;
    contains: string[];
    note: string | null;
    favorite: boolean;
    groups: number[];
};

export type Option = { id: number; name: string; price: number; effect: string | null; default: boolean };
export type OptionGroup = { id: number; slug: string; name: string; hint: string | null; multiple: boolean; options: Option[] };

export type Voucher = {
    code: string;
    name: string;
    description: string | null;
    kind: 'persen' | 'nominal' | 'ongkir';
    amount: number;
    maxDiscount: number | null;
    minSubtotal: number;
    minDrinks: number;
    methods: Method[] | null;
    endsOn: string | null;
    fromTime: string | null;
    toTime: string | null;
    perMember: number | null;
    firstOrder: boolean;
    group: boolean;
};

export type Settings = {
    card_windows: number;
    reward_max: number;
    prep_minutes: number;
    drink_seconds: number;
    food_minutes: number;
    slot_minutes: number;
    days_ahead: number;
    delivery_radius: number;
    delivery_base: number;
    delivery_base_km: number;
    delivery_per_km: number;
    delivery_min: number;
    delivery_minutes_per_km: number;
    unpaid_minutes: number;
    price_note: string;
};

export type Catalog = {
    prototype: boolean;
    instagram: string;
    settings: Settings;
    stores: Store[];
    categories: Category[];
    products: Product[];
    groups: OptionGroup[];
    vouchers: Voucher[];
    announcements: { id: number; store: string | null; message: string }[];
    areas: Record<string, [number, number]>;
};

export type Place = { area: string | null; lat: number | null; lng: number | null; address: string };

/** Satu baris yang dikirim ke server. */
export type ItemInput = { product: number; quantity: number; options: number[]; note?: string | null; person?: string | null };

export type OrderOption = { group: string; name: string; price: number; effect: string | null; default: boolean };
export type OrderItem = {
    id: number;
    product: number | null;
    kind: 'minuman' | 'makanan';
    name: string;
    art: string | null;
    price: number;
    quantity: number;
    options: OrderOption[];
    note: string | null;
    person: string | null;
    done: boolean;
};

export type BoardOrder = {
    token: string;
    label: string;
    status: Status;
    method: Method;
    channel: string;
    store: string;
    table: string | null;
    name: string;
    phone: string | null;
    address: string | null;
    area: string | null;
    distance: number | null;
    note: string | null;
    total: number;
    paymentMethod: Payment;
    paymentStatus: 'belum' | 'lunas' | 'perlu_dikembalikan' | 'dikembalikan';
    isGroup: boolean;
    isDemo: boolean;
    itemCount: number;
    drinkCount: number;
    createdAt: string;
    scheduledAt: string | null;
    promisedAt: string | null;
    paidAt: string | null;
    startedAt: string | null;
    readyAt: string | null;
    completedAt: string | null;
    items: OrderItem[];
};

export type Order = BoardOrder & {
    subtotal: number;
    rewardDiscount: number;
    voucherDiscount: number;
    deliveryFee: number;
    voucherCode: string | null;
    payBefore: string | null;
    qr: { payload: string; isDemo: boolean } | null;
    ahead: number;
    canCancel: boolean;
    cancelReason: string | null;
    windows: number;
    feedback: number | null;
};

export type BoardData = {
    orders: BoardOrder[];
    now: string;
    store?: { slug: string; name: string; status: { open: boolean; text: string }; pausedUntil: string | null };
    wait?: [number, number];
    doneToday?: number;
};

export type Member = {
    name: string | null;
    phone: string | null;
    windows: number;
    rewards: number;
    drinks: number;
    hasOrdered: boolean;
    usedVouchers: string[];
    stamps: { windows: number; rewards: number; note: string; at: string }[];
};

export type GroupPerson = { id: number; name: string; host: boolean; ready: boolean; me: boolean; items: ItemInput[]; total: number };
export type Group = { token: string; title: string; store: string; status: 'terbuka' | 'terkunci' | 'dipesan'; order: string | null; members: GroupPerson[] };

export type PlaceOrder = {
    store: string;
    method: Method;
    payment: Payment;
    items: ItemInput[];
    name: string;
    phone: string | null;
    note: string | null;
    voucher: string | null;
    reward: boolean;
    area: string | null;
    lat: number | null;
    lng: number | null;
    address: string | null;
    table: string | null;
    tableName: string | null;
    scheduledAt: string | null;
    total: number;
    group: string | null;
};

export type BoardAction = 'maju' | 'mundur' | 'bayar' | 'batal' | 'item';
