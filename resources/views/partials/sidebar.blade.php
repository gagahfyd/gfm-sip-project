@php
    $user = auth()->user();
    $role = $user?->role;

    $roleDisplayLabel = match ($role) {
        \App\Enums\UserRole::ADMIN => 'Staf Administrasi',
        \App\Enums\UserRole::DIREKTUR => 'Direktur',
        \App\Enums\UserRole::PENERIMA_LAPANGAN => 'Staf Lapangan',
        default => $role?->label() ?? '',
    };

    $userName = trim((string) ($user?->nama ?? $user?->name ?? ''));
    $showFooterRole = $roleDisplayLabel !== ''
        && mb_strtolower($userName) !== mb_strtolower($roleDisplayLabel);

    $dashboardItem = match ($role) {
        \App\Enums\UserRole::StafAdministrasi => [
            'label' => 'Dashboard',
            'route' => 'administrasi.index',
            'active' => request()->routeIs('administrasi.index'),
        ],
        \App\Enums\UserRole::Direktur => [
            'label' => 'Dashboard',
            'route' => 'direktur.index',
            'active' => request()->routeIs('direktur.index'),
        ],
        \App\Enums\UserRole::StafPenerimaLapangan => [
            'label' => 'Dashboard',
            'route' => 'lapangan.index',
            'active' => request()->routeIs('lapangan.index'),
        ],
        default => null,
    };

    $navGroups = match ($role) {
        \App\Enums\UserRole::StafAdministrasi => [
            [
                'heading' => 'Administrasi Pengadaan',
                'items' => [
                    [
                        'label' => 'Transaksi Pengadaan',
                        'route' => 'administrasi.transaksi-pengadaan.index',
                        'active' => request()->routeIs('administrasi.transaksi-pengadaan.*'),
                    ],
                    [
                        'label' => 'Kontrak',
                        'route' => 'administrasi.kontrak.index',
                        'active' => request()->routeIs('administrasi.kontrak.*'),
                    ],
                    [
                        'label' => 'Purchase Order',
                        'route' => 'purchase-order.index',
                        'active' => request()->routeIs('purchase-order.*') || request()->routeIs('administrasi.purchase-order.*'),
                    ],
                    [
                        'label' => 'Penerimaan Barang',
                        'route' => 'penerimaan-barang.index',
                        'active' => request()->routeIs('penerimaan-barang.*'),
                    ],
                    [
                        'label' => 'Ketidaksesuaian',
                        'route' => 'ketidaksesuaian.index',
                        'active' => request()->routeIs('ketidaksesuaian.*'),
                    ],
                    [
                        'label' => 'PKS',
                        'route' => 'pks.index',
                        'active' => request()->routeIs('pks.*') || request()->routeIs('administrasi.pks.*'),
                    ],
                    [
                        'label' => 'Penempatan SDM',
                        'route' => 'penempatan-sdm.index',
                        'active' => request()->routeIs('penempatan-sdm.*') || request()->routeIs('administrasi.penempatan-sdm.*'),
                    ],
                ],
            ],
            [
                'heading' => 'Keuangan',
                'items' => [
                    [
                        'label' => 'Invoice',
                        'route' => 'keuangan.invoice.index',
                        'active' => request()->routeIs('keuangan.invoice.*') || request()->routeIs('keuangan.pembayaran.*'),
                    ],
                    [
                        'label' => 'Kuitansi',
                        'route' => 'keuangan.kuitansi.index',
                        'active' => request()->routeIs('keuangan.kuitansi.*'),
                    ],
                ],
            ],
            [
                'heading' => 'Master Data',
                'items' => [
                    [
                        'label' => 'Klien',
                        'route' => 'administrasi.klien.index',
                        'active' => request()->routeIs('administrasi.klien.*'),
                    ],
                    [
                        'label' => 'Vendor',
                        'route' => 'administrasi.vendor.index',
                        'active' => request()->routeIs('administrasi.vendor.*'),
                    ],
                    [
                        'label' => 'Tenaga Kerja',
                        'route' => 'administrasi.tenaga-kerja.index',
                        'active' => request()->routeIs('administrasi.tenaga-kerja.*'),
                    ],
                    [
                        'label' => 'Pengguna',
                        'route' => 'administrasi.pengguna.index',
                        'active' => request()->routeIs('administrasi.pengguna.*'),
                    ],
                ],
            ],
        ],
        \App\Enums\UserRole::Direktur => [
            [
                'heading' => 'Pengawasan & Persetujuan',
                'items' => [
                    [
                        'label' => 'Kontrak',
                        'route' => 'direktur.kontrak.index',
                        'active' => request()->routeIs('direktur.kontrak.*'),
                    ],
                    [
                        'label' => 'Purchase Order',
                        'route' => 'purchase-order.index',
                        'active' => request()->routeIs('purchase-order.*'),
                    ],
                    [
                        'label' => 'Penerimaan Barang',
                        'route' => 'penerimaan-barang.index',
                        'active' => request()->routeIs('penerimaan-barang.*'),
                    ],
                    [
                        'label' => 'Ketidaksesuaian',
                        'route' => 'ketidaksesuaian.index',
                        'active' => request()->routeIs('ketidaksesuaian.*'),
                    ],
                    [
                        'label' => 'PKS',
                        'route' => 'pks.index',
                        'active' => request()->routeIs('pks.*'),
                    ],
                    [
                        'label' => 'Penempatan SDM',
                        'route' => 'penempatan-sdm.index',
                        'active' => request()->routeIs('penempatan-sdm.*'),
                    ],
                ],
            ],
            [
                'heading' => 'Keuangan',
                'items' => [
                    [
                        'label' => 'Invoice',
                        'route' => 'keuangan.invoice.index',
                        'active' => request()->routeIs('keuangan.invoice.*') || request()->routeIs('keuangan.pembayaran.*'),
                    ],
                    [
                        'label' => 'Kuitansi',
                        'route' => 'keuangan.kuitansi.index',
                        'active' => request()->routeIs('keuangan.kuitansi.*'),
                    ],
                ],
            ],
        ],
        \App\Enums\UserRole::StafPenerimaLapangan => [
            [
                'heading' => 'Penerimaan Lapangan',
                'items' => [
                    [
                        'label' => 'Purchase Order',
                        'route' => 'purchase-order.index',
                        'active' => request()->routeIs('purchase-order.*'),
                    ],
                    [
                        'label' => 'Penerimaan Barang',
                        'route' => 'penerimaan-barang.index',
                        'active' => request()->routeIs('penerimaan-barang.*') || request()->routeIs('lapangan.penerimaan.*'),
                    ],
                ],
            ],
        ],
        default => [],
    };

    $initialOpenGroups = [];
    $anyActiveGroup = false;

    foreach ($navGroups as $idx => $group) {
        $isGroupActive = collect($group['items'])->contains(fn (array $item): bool => (bool) ($item['active'] ?? false));
        $initialOpenGroups[$idx] = $isGroupActive;
        if ($isGroupActive) {
            $anyActiveGroup = true;
        }
    }

    if (! $anyActiveGroup && $initialOpenGroups !== []) {
        $initialOpenGroups[0] = true;
    }
@endphp

<aside
    id="app-sidebar"
    aria-label="Navigasi utama"
    x-bind:class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-border bg-surface transition-transform duration-200 ease-out lg:translate-x-0"
>
    <div class="flex h-14 items-center justify-between border-b border-border px-4">
        <a
            href="{{ $user ? route($user->homeRouteName()) : route('login') }}"
            class="flex min-w-0 items-center gap-2.5 rounded-lg py-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
        >
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-accent text-xs font-bold tracking-tight text-ink">
                GFM
            </div>
            <div class="min-w-0">
                <p class="truncate text-sm font-bold leading-tight text-ink">GFM SIP</p>
                <p class="truncate text-[11px] font-medium text-muted">PT Golden Fortune Makmur</p>
            </div>
        </a>

        <button
            type="button"
            x-on:click="sidebarOpen = false"
            aria-label="Tutup menu navigasi"
            class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg text-muted hover:bg-gray-100 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy lg:hidden"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <nav
        x-data="{ openGroups: @js($initialOpenGroups) }"
        class="flex-1 space-y-2 overflow-y-auto px-3 py-4"
    >
        @if ($dashboardItem && Route::has($dashboardItem['route']))
            <div class="pb-1">
                <a
                    href="{{ route($dashboardItem['route']) }}"
                    @if ($dashboardItem['active']) aria-current="page" @endif
                    @class([
                        'flex min-h-9 items-center rounded-lg px-3 py-1.5 text-[13px] font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy',
                        'bg-navy text-white' => $dashboardItem['active'],
                        'text-ink hover:bg-gray-100' => ! $dashboardItem['active'],
                    ])
                >
                    <span class="truncate">{{ $dashboardItem['label'] }}</span>
                </a>
            </div>
        @endif

        @foreach ($navGroups as $idx => $group)
            @php
                $isInitiallyOpen = (bool) ($initialOpenGroups[$idx] ?? false);
            @endphp
            <div>
                <button
                    type="button"
                    x-on:click="openGroups[{{ $idx }}] = !openGroups[{{ $idx }}]"
                    x-bind:aria-expanded="openGroups[{{ $idx }}].toString()"
                    aria-expanded="{{ $isInitiallyOpen ? 'true' : 'false' }}"
                    aria-controls="sidebar-group-{{ $idx }}"
                    class="flex w-full cursor-pointer items-center justify-between rounded-md px-2.5 py-2 text-left text-[11px] font-semibold uppercase tracking-wider text-muted transition-colors hover:bg-gray-100/70 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                >
                    <span class="truncate">{{ $group['heading'] }}</span>
                    <svg
                        class="h-4 w-4 shrink-0 text-muted transition-transform duration-150"
                        x-bind:class="openGroups[{{ $idx }}] ? 'rotate-180' : ''"
                        viewBox="0 0 20 20"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.75"
                        aria-hidden="true"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 8l4 4 4-4" />
                    </svg>
                </button>

                <ul
                    id="sidebar-group-{{ $idx }}"
                    x-show="openGroups[{{ $idx }}]"
                    @if (! $isInitiallyOpen) x-cloak @endif
                    class="mt-1 space-y-0.5 pl-1"
                >
                    @foreach ($group['items'] as $item)
                        @if (Route::has($item['route']))
                            <li>
                                <a
                                    href="{{ route($item['route']) }}"
                                    @if ($item['active']) aria-current="page" @endif
                                    @class([
                                        'flex min-h-9 items-center rounded-lg px-3 py-1.5 text-[13px] font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy',
                                        'bg-navy text-white' => $item['active'],
                                        'text-ink hover:bg-gray-100' => ! $item['active'],
                                    ])
                                >
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="border-t border-border px-4 py-3">
        <p class="truncate text-xs font-semibold text-ink">{{ $userName ?: $roleDisplayLabel }}</p>
        @if ($showFooterRole)
            <p class="mt-0.5 truncate text-[11px] text-muted">{{ $roleDisplayLabel }}</p>
        @endif
    </div>
</aside>
