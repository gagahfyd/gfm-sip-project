<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SharedPrimitivesUiTest extends TestCase
{
    public function test_button_variants_and_compact_sizes_render_consistently(): void
    {
        $primary = Blade::render('<x-button>Simpan</x-button>');
        $this->assertStringContainsString('bg-navy text-white', $primary);
        $this->assertStringContainsString('min-h-9', $primary);
        $this->assertStringContainsString('rounded-lg', $primary);

        $secondary = Blade::render('<x-button variant="secondary" size="sm">Batal</x-button>');
        $this->assertStringContainsString('border-gray-300 bg-surface', $secondary);
        $this->assertStringContainsString('min-h-8', $secondary);

        $outline = Blade::render('<x-button variant="outline" href="/test">Pratinjau</x-button>');
        $this->assertStringContainsString('<a href="/test"', $outline);
        $this->assertStringContainsString('border-navy/25 bg-transparent text-navy', $outline);

        $danger = Blade::render('<x-button variant="danger" size="lg">Hapus</x-button>');
        $this->assertStringContainsString('bg-[#B91C1C] text-white', $danger);
        $this->assertStringContainsString('min-h-10', $danger);
    }

    public function test_card_uses_subtle_border_without_decorative_shadow(): void
    {
        $card = Blade::render('<x-card title="Ringkasan" description="Info ringkas">Konten</x-card>');

        $this->assertStringContainsString('rounded-lg border border-border bg-surface', $card);
        $this->assertStringNotContainsString('shadow-xs', $card);
        $this->assertStringContainsString('Ringkasan', $card);
        $this->assertStringContainsString('Info ringkas', $card);
    }

    public function test_status_badge_renders_compact_semantic_tones(): void
    {
        foreach ([
            'success' => 'text-emerald-800',
            'warning' => 'text-amber-900',
            'danger' => 'text-[#B91C1C]',
            'info' => 'text-sky-900',
            'accent' => 'bg-accent text-ink',
            'neutral' => 'bg-surface-subtle text-ink',
        ] as $tone => $expectedClass) {
            $badge = Blade::render('<x-status-badge tone="'.$tone.'">Status</x-status-badge>');
            $this->assertStringContainsString($expectedClass, $badge);
            $this->assertStringContainsString('px-2 py-0.5 text-[11px]', $badge);
        }
    }

    public function test_empty_state_renders_compact_container(): void
    {
        $empty = Blade::render('<x-empty-state title="Kosong" description="Belum ada data." />');

        $this->assertStringContainsString('rounded-lg border border-dashed border-gray-300', $empty);
        $this->assertStringContainsString('px-5 py-7', $empty);
        $this->assertStringContainsString('Kosong', $empty);
    }
}
