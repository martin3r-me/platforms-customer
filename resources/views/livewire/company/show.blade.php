{{--
    Customer · Betrieb-Cockpit — eigene Routen je Funktion, Navigation in der inneren
    Sidebar. Abschnitt kommt aus $section. Real: Übersicht + Gefährdungsbeurteilungen.
    Platzhalter: Beschäftigte, Betreuung, Preise, Begehungen.
--}}

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar :title="$entity->name" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="array_values(array_filter([
            ['label' => 'Kundenbetriebe', 'route' => 'customer.companies.index', 'icon' => 'building-office-2'],
            $parent ? ['label' => $parent->name, 'route' => 'customer.companies.show', 'params' => [$parent->id]] : null,
            ['label' => $entity->name],
        ]))">
            @if($section === 'risk')
                <x-nx-button variant="primary" size="sm" wire:click="$set('showCreate', true)">
                    @svg('heroicon-o-plus', 'w-4 h-4')
                    <span>Neue Gefährdungsbeurteilung</span>
                </x-nx-button>
            @endif
            @if($section === 'activities' && !empty($activityTemplates))
                <x-nx-button variant="primary" size="sm" wire:click="$set('showTemplateModal', true)">
                    @svg('heroicon-o-sparkles', 'w-4 h-4')
                    <span>Aus Vorlage</span>
                </x-nx-button>
            @endif
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        {{-- Betrieb-Kopf --}}
        <x-nx-card>
            <div class="flex items-center gap-3">
                @svg($parent ? 'heroicon-o-building-office' : 'heroicon-o-building-office-2', 'w-6 h-6 text-[color:var(--nx-muted)]')
                <div>
                    <div class="text-sm font-medium text-[color:var(--nx-text)]">{{ $entity->name }}</div>
                    <div class="text-xs text-[color:var(--nx-muted)]">{{ $entity->type?->name }}</div>
                </div>
            </div>
        </x-nx-card>

        {{-- ═══ Übersicht ═══ --}}
        @if($section === 'overview')
            <x-nx-section icon="heroicon-o-identification" title="Steckbrief"
                          description="Basis aus dem Org-Graphen, angereichert aus dem CRM (falls verknüpft).">
                <x-nx-card>
                    <div class="space-y-3">
                        {{-- Basis (immer, aus organization) --}}
                        <div>
                            <div class="text-sm font-medium text-[color:var(--nx-text)]">{{ $entity->name }}</div>
                            <div class="text-xs text-[color:var(--nx-muted)]">{{ $entity->type?->name }}</div>
                        </div>

                        @if($crmProfile)
                            {{-- CRM-Anreicherung (crm_company am selben Knoten, graph-nativ) --}}
                            @php
                                $labels = ['legal_name' => 'Rechtsname', 'status' => 'Status', 'industry' => 'Branche', 'address' => 'Anschrift', 'phone' => 'Telefon', 'email' => 'E-Mail', 'website' => 'Website', 'vat_number' => 'USt-IdNr'];
                            @endphp
                            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1 text-sm border-t border-[color:var(--nx-line)] pt-3">
                                @foreach($labels as $key => $label)
                                    @if(!empty($crmProfile[$key]))
                                        <div>
                                            <dt class="text-[color:var(--nx-muted)]">{{ $label }}</dt>
                                            <dd class="text-[color:var(--nx-text)]">{{ $crmProfile[$key] }}</dd>
                                        </div>
                                    @endif
                                @endforeach
                            </dl>
                            <div class="inline-flex items-center gap-1 text-xs text-[color:var(--nx-faint)]">
                                @svg('heroicon-o-link', 'w-3 h-3') Quelle: CRM (am Knoten verknüpft)
                            </div>
                        @else
                            <div class="border-t border-[color:var(--nx-line)] pt-3 space-y-2">
                                <div class="text-xs text-[color:var(--nx-faint)]">
                                    Keine CRM-Firma verknüpft. Stammdaten & Kontakt erscheinen hier, sobald der Betrieb im CRM gepflegt und am Knoten verknüpft ist.
                                </div>
                                @if($crmDirectoryAvailable)
                                    <x-nx-button variant="secondary" size="sm" wire:click="openCrmLink">
                                        @svg('heroicon-o-link', 'w-4 h-4')
                                        <span>Mit CRM verknüpfen</span>
                                    </x-nx-button>
                                @endif
                            </div>
                        @endif
                    </div>
                </x-nx-card>
            </x-nx-section>

            <x-nx-section icon="heroicon-o-building-office" title="Abteilungen" :hint="$children->count()">
                @if($children->isEmpty())
                    <x-nx-card>
                        <x-nx-empty icon="heroicon-o-building-office">
                            Keine Abteilungen. Struktur wird im Organization-Modul gepflegt.
                        </x-nx-empty>
                    </x-nx-card>
                @else
                    <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                        @foreach($children as $child)
                            <a href="{{ route('customer.companies.show', $child->id) }}" wire:navigate
                               class="flex items-center justify-between px-4 py-2.5 hover:bg-[color:var(--nx-hover)]">
                                <span class="flex items-center gap-2 min-w-0">
                                    @svg('heroicon-o-building-office', 'w-4 h-4 text-[color:var(--nx-muted)]')
                                    <span class="truncate text-[color:var(--nx-text)]">{{ $child->name }}</span>
                                    <span class="text-xs text-[color:var(--nx-faint)]">{{ $child->type?->name }}</span>
                                </span>
                                @svg('heroicon-o-chevron-right', 'w-4 h-4 text-[color:var(--nx-faint)] shrink-0')
                            </a>
                        @endforeach
                    </x-nx-card>
                @endif
            </x-nx-section>
        @endif

        {{-- ═══ Gefährdungsbeurteilungen (real) ═══ --}}
        @if($section === 'risk')
            <x-nx-section icon="heroicon-o-shield-exclamation" title="Gefährdungsbeurteilungen" :hint="$riskAssessments->count()">
                @if($riskAssessments->isEmpty())
                    <x-nx-card>
                        <x-nx-empty icon="heroicon-o-shield-exclamation">
                            Noch keine Gefährdungsbeurteilung für diesen Betrieb/Bereich.
                            <x-slot name="action">
                                <x-nx-button variant="secondary" size="sm" wire:click="$set('showCreate', true)">
                                    Neue Gefährdungsbeurteilung
                                </x-nx-button>
                            </x-slot>
                        </x-nx-empty>
                    </x-nx-card>
                @else
                    <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                        @foreach($riskAssessments as $ra)
                            <a href="{{ route('customer.risk-assessments.show', $ra->id) }}" wire:navigate
                               class="flex items-center justify-between px-4 py-2.5 hover:bg-[color:var(--nx-hover)]">
                                <span class="flex items-center gap-2 min-w-0">
                                    @svg('heroicon-o-shield-exclamation', 'w-4 h-4 text-[color:var(--nx-muted)]')
                                    <span class="truncate text-[color:var(--nx-text)]">{{ $ra->title ?? 'Ohne Titel' }}</span>
                                    @if($ra->activity)
                                        <span class="inline-flex items-center gap-1 text-xs rounded-full px-2 py-0.5 bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)]">
                                            @svg('heroicon-o-identification', 'w-3 h-3')
                                            {{ $ra->activity->name }}
                                        </span>
                                    @elseif($ra->work_area)
                                        <span class="text-xs text-[color:var(--nx-faint)]">{{ $ra->work_area }}</span>
                                    @endif
                                </span>
                                <span class="shrink-0">
                                    @if($ra->status)
                                        <x-nx-badge dot>{{ $ra->status->label() }}</x-nx-badge>
                                    @endif
                                </span>
                            </a>
                        @endforeach
                    </x-nx-card>
                @endif
            </x-nx-section>
        @endif

        {{-- ═══ Patienten (real — aus Fachmodulen aggregiert, Sprung in die Akte) ═══ --}}
        @if($section === 'patients')
            <x-nx-section icon="heroicon-o-user-group" title="Patienten"
                          description="Patienten dieses Betriebs (inkl. Abteilungen) aus den Beschäftigungen — Klick springt in die Akte."
                          :hint="count($patients)">
                @if(empty($patients))
                    <x-nx-card>
                        <x-nx-empty icon="heroicon-o-user-group">
                            Keine Patienten an diesem Betrieb. Beschäftigte werden im Arbeitsmedizin-Modul angelegt.
                        </x-nx-empty>
                    </x-nx-card>
                @else
                    <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                        @foreach($patients as $p)
                            <a href="{{ $p['url'] }}" wire:navigate
                               class="flex items-center justify-between px-4 py-2.5 hover:bg-[color:var(--nx-hover)]">
                                <span class="flex items-center gap-2 min-w-0">
                                    @svg('heroicon-o-user', 'w-4 h-4 text-[color:var(--nx-muted)]')
                                    <span class="truncate text-[color:var(--nx-text)]">{{ $p['name'] }}</span>
                                    @if(!empty($p['subtitle']))
                                        <span class="text-xs text-[color:var(--nx-faint)]">{{ $p['subtitle'] }}</span>
                                    @endif
                                </span>
                                <span class="flex items-center gap-2 shrink-0">
                                    @if(!empty($p['meta']))
                                        <span class="text-xs text-[color:var(--nx-faint)]">{{ $p['meta'] }}</span>
                                    @endif
                                    @svg('heroicon-o-chevron-right', 'w-4 h-4 text-[color:var(--nx-faint)]')
                                </span>
                            </a>
                        @endforeach
                    </x-nx-card>
                @endif
            </x-nx-section>
        @endif

        {{-- ═══ Vorsorgekartei (Betrieb → Vorsorge-Fälligkeiten) ═══ --}}
        @if($section === 'vorsorge' && $kartei)
            @php
                $statusMeta = [
                    'overdue' => ['label' => 'überfällig', 'color' => '#b42318', 'bg' => 'rgba(180,35,24,.10)'],
                    'missing' => ['label' => 'fehlt',      'color' => '#7c3aed', 'bg' => 'transparent'],
                    'due'     => ['label' => 'fällig',     'color' => '#b45309', 'bg' => 'rgba(180,83,9,.10)'],
                    'open'    => ['label' => 'offen',      'color' => '#6b7280', 'bg' => 'rgba(107,114,128,.12)'],
                    'ok'      => ['label' => 'aktuell',    'color' => '#15803d', 'bg' => 'rgba(21,128,61,.10)'],
                ];
                $c   = $kartei['counts'];
                $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('m/Y') : null;

                // Pivot der vorhandenen Zeilen → Belegschafts-Matrix
                $rows = $kartei['rows'];
                $vkPatients = []; $vkOccasions = []; $vkCells = [];
                foreach ($rows as $r) {
                    $pid = (int) ($r['patient_id'] ?? 0);
                    $occ = $r['occasion'] ?: '—';
                    $vkPatients[$pid] ??= ['id' => $pid, 'name' => $r['patient_name'], 'position' => $r['position'] ?? null];
                    $vkOccasions[$occ] = true;
                    $vkCells[$pid][$occ] = $r;
                }
                uasort($vkPatients, fn ($a, $b) => strcmp($a['name'], $b['name']));
                ksort($vkOccasions); $vkOccasions = array_keys($vkOccasions);
                $vkPatients = array_values($vkPatients);

                $vkUeber = array_values(array_filter($rows, fn ($r) => ($r['status'] ?? '') === 'overdue'));
                usort($vkUeber, fn ($a, $b) => strcmp((string) ($a['next_due'] ?? ''), (string) ($b['next_due'] ?? '')));
                $vkDue = array_values(array_filter($rows, fn ($r) => ($r['status'] ?? '') === 'due'));
                usort($vkDue, fn ($a, $b) => strcmp((string) ($a['next_due'] ?? ''), (string) ($b['next_due'] ?? '')));
                $vkGap = array_values(array_filter($rows, fn ($r) => in_array($r['status'] ?? '', ['missing', 'open'], true)));

                $cellDetail = ($cellPatient !== null && $cellOccasion !== null)
                    ? ($vkCells[$cellPatient][$cellOccasion] ?? null) : null;
            @endphp

            <style>
                .vk-scroll{overflow-x:auto}
                table.vk{border-collapse:separate;border-spacing:0;width:100%;min-width:640px}
                table.vk .cnr{position:sticky;left:0;z-index:2;background:var(--nx-surface);border-right:1px solid var(--nx-line-strong);border-bottom:1px solid var(--nx-line-strong);min-width:190px;padding:8px 12px;font-size:.62rem;text-transform:uppercase;letter-spacing:.09em;color:var(--nx-faint);font-weight:600}
                table.vk thead .ch{border-bottom:1px solid var(--nx-line-strong);padding:8px 10px;text-align:left;white-space:nowrap;font-weight:640;font-size:.84rem;vertical-align:bottom}
                table.vk tbody .nc{position:sticky;left:0;z-index:1;background:var(--nx-surface);border-right:1px solid var(--nx-line-strong);border-bottom:1px solid var(--nx-line);padding:9px 12px;min-width:190px}
                table.vk tbody tr:hover .nc{background:var(--nx-hover)}
                table.vk td.c{border-bottom:1px solid var(--nx-line);border-right:1px solid var(--nx-line);padding:6px 8px}
                table.vk td.c.hit{cursor:pointer} table.vk td.c.hit:hover{background:var(--nx-hover)}
                .vk-nm{font-weight:600;font-size:.9rem} .vk-role{color:var(--nx-muted);font-size:.76rem;margin-top:1px}
                .kchip{display:inline-flex;align-items:center;gap:6px;border-radius:6px;padding:4px 8px;font-size:.78rem;white-space:nowrap}
                .kchip.miss{border:1px dashed #b58a4a} .kchip .d{width:7px;height:7px;border-radius:50%;flex:none}
                .kchip .t{font-weight:600} .kchip .dt{font-variant-numeric:tabular-nums;font-size:.74rem;opacity:.75}
                .vk-li{display:flex;align-items:center;gap:12px;padding:10px 4px;border-bottom:1px solid var(--nx-line)}
                .vk-li:last-child{border-bottom:0}
                .vk-li .who{min-width:170px} .vk-li .who .n{font-weight:600} .vk-li .who .r{font-size:.76rem;color:var(--nx-muted)}
                .vk-li .an{flex:1;font-size:.86rem}
            </style>

            <x-nx-section icon="heroicon-o-shield-check" title="Vorsorgekartei"
                          description="Soll aus der Tätigkeit, Ist aus der Vorsorge — je Beschäftigtem (inkl. Abteilungen). Zelle anklicken für Details, Akte-Link springt in den Patienten."
                          :hint="$kartei['employees_action'].' / '.$kartei['employees_total']">

                {{-- Kopfzahl + Zähler --}}
                <x-nx-card>
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="text-2xl font-semibold text-[color:var(--nx-text)]">
                                {{ $kartei['employees_action'] }}
                                <span class="text-[color:var(--nx-muted)] text-base font-normal">von {{ $kartei['employees_total'] }} Beschäftigten</span>
                            </div>
                            <div class="text-sm text-[color:var(--nx-muted)]">mit Handlungsbedarf (überfällig, fällig oder offen)</div>
                        </div>
                        <div class="flex items-center gap-2">
                            @foreach(['overdue','missing','due','open'] as $s)
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
                                      style="color:{{ $statusMeta[$s]['color'] }};background:{{ $statusMeta[$s]['bg'] === 'transparent' ? 'rgba(124,58,237,.10)' : $statusMeta[$s]['bg'] }}">
                                    {{ $c[$s] }} {{ ucfirst($statusMeta[$s]['label']) }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </x-nx-card>

                @if(empty($rows))
                    <x-nx-card>
                        <x-nx-empty icon="heroicon-o-shield-check">
                            Keine Vorsorgen an diesem Betrieb erfasst. Vorsorgen entstehen aus der Gefährdungsbeurteilung oder je Beschäftigtem im Arbeitsmedizin-Modul.
                        </x-nx-empty>
                    </x-nx-card>
                @else
                    {{-- Perspektiven --}}
                    <div class="flex gap-1 border-b border-[color:var(--nx-line)] -mt-1">
                        @foreach(['matrix' => 'Matrix · Belegschaft', 'zeit' => 'Zeitachse', 'ueber' => 'Überfällig'] as $k => $lbl)
                            <button wire:click="setKarteiView('{{ $k }}')"
                                    class="px-4 py-2 -mb-px text-sm font-semibold border-b-2 {{ $karteiView === $k ? 'border-[color:var(--nx-text)] text-[color:var(--nx-text)]' : 'border-transparent text-[color:var(--nx-faint)] hover:text-[color:var(--nx-muted)]' }}">
                                {{ $lbl }}@if($k === 'ueber' && $c['overdue'])<span class="ml-1.5 text-xs font-bold rounded-full px-1.5 py-0.5" style="color:#b42318;background:rgba(180,35,24,.12)">{{ $c['overdue'] }}</span>@endif
                            </button>
                        @endforeach
                    </div>

                    {{-- Drill-in-Detail (inline) --}}
                    @if($cellDetail)
                        @php $m = $statusMeta[$cellDetail['status']] ?? $statusMeta['ok']; @endphp
                        <x-nx-card>
                            <div class="flex flex-wrap items-center justify-between gap-4">
                                <div class="flex items-center gap-4">
                                    <div>
                                        <div class="font-semibold text-[color:var(--nx-text)]">{{ $cellDetail['patient_name'] }}</div>
                                        <div class="text-sm text-[color:var(--nx-muted)]">{{ $cellDetail['occasion'] ?? '—' }} · {{ $cellDetail['care_type_label'] ?? '' }}</div>
                                    </div>
                                    <span class="kchip" style="color:{{ $m['color'] }};background:{{ $m['bg'] === 'transparent' ? 'rgba(124,58,237,.10)' : $m['bg'] }}">
                                        <span class="d" style="background:{{ $m['color'] }}"></span><span class="t">{{ ucfirst($m['label']) }}</span>
                                        @if($fmt($cellDetail['next_due'] ?? null))<span class="dt">· {{ \Illuminate\Support\Carbon::parse($cellDetail['next_due'])->format('d.m.Y') }}</span>@endif
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-nx-button variant="primary" size="sm" :href="$cellDetail['url'].'?ret_company='.$entity->id" wire:navigate>Zur Akte</x-nx-button>
                                    <x-nx-button variant="ghost" size="sm" wire:click="closeCell">Schließen</x-nx-button>
                                </div>
                            </div>
                            <div class="mt-3 text-xs text-[color:var(--nx-faint)] bg-[color:var(--nx-hover)] rounded-md px-2.5 py-1.5">🔒 Nur Anlass, Art und Frist — Befunde bleiben in der Akte (Schweigepflicht).</div>
                        </x-nx-card>
                    @endif

                    {{-- MATRIX --}}
                    @if($karteiView === 'matrix')
                        <x-nx-card flush class="p-0">
                            <div class="vk-scroll">
                                <table class="vk">
                                    <thead><tr>
                                        <th class="cnr">Beschäftigte:r · Tätigkeit</th>
                                        @foreach($vkOccasions as $occ)<th class="ch">{{ $occ }}</th>@endforeach
                                    </tr></thead>
                                    <tbody>
                                        @foreach($vkPatients as $p)
                                            <tr>
                                                <td class="nc"><div class="vk-nm">{{ $p['name'] }}</div><div class="vk-role">{{ $p['position'] ?? '—' }}</div></td>
                                                @foreach($vkOccasions as $occ)
                                                    @php $r = $vkCells[$p['id']][$occ] ?? null; @endphp
                                                    @if($r)
                                                        @php $m = $statusMeta[$r['status']] ?? $statusMeta['ok']; @endphp
                                                        <td class="c hit" wire:click="openCell({{ $p['id'] }}, @js($occ))">
                                                            <span class="kchip {{ ($r['status'] ?? '') === 'missing' ? 'miss' : '' }}" style="color:{{ $m['color'] }};background:{{ $m['bg'] }}">
                                                                <span class="d" style="background:{{ $m['color'] }}"></span><span class="t">{{ $m['label'] }}</span>@if($fmt($r['next_due'] ?? null))<span class="dt">{{ $fmt($r['next_due']) }}</span>@endif
                                                            </span>
                                                        </td>
                                                    @else
                                                        <td class="c"><span class="text-[color:var(--nx-faint)] pl-2">–</span></td>
                                                    @endif
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </x-nx-card>
                        <div class="text-xs text-[color:var(--nx-faint)]">↻ Geschlossener Loop: Tätigkeit setzt das Soll → Termin → Bescheinigung schreibt die nächste Frist zurück in die Kartei.</div>

                    {{-- ZEITACHSE --}}
                    @elseif($karteiView === 'zeit')
                        @foreach(['overdue' => ['Überfällig', $vkUeber], 'due' => ['Fällig ≤ 60 Tage', $vkDue], 'gap' => ['Soll-Lücke / ohne Frist', $vkGap]] as $bk => $def)
                            @if(!empty($def[1]))
                                <div>
                                    <div class="flex items-center gap-2 mb-1.5 mt-1">
                                        <span class="font-semibold {{ $bk === 'overdue' ? 'text-[#b42318]' : 'text-[color:var(--nx-text)]' }}">{{ $def[0] }}</span>
                                        <span class="text-xs text-[color:var(--nx-muted)] bg-[color:var(--nx-hover)] rounded-full px-2">{{ count($def[1]) }}</span>
                                    </div>
                                    <x-nx-card>
                                        @foreach($def[1] as $r)
                                            @php $m = $statusMeta[$r['status']] ?? $statusMeta['ok']; @endphp
                                            <div class="vk-li">
                                                <div class="tabular-nums text-sm font-bold" style="min-width:72px;color:{{ $bk === 'overdue' ? '#b42318' : 'var(--nx-text)' }}">{{ $fmt($r['next_due'] ?? null) ?? '—' }}</div>
                                                <div class="who"><div class="n">{{ $r['patient_name'] }}</div><div class="r">{{ $r['position'] ?? '—' }}</div></div>
                                                <div class="an">{{ $r['occasion'] ?? '—' }} <span class="text-[color:var(--nx-faint)]">· {{ $r['care_type_label'] ?? '' }}</span></div>
                                                <span class="kchip {{ ($r['status'] ?? '') === 'missing' ? 'miss' : '' }}" style="color:{{ $m['color'] }};background:{{ $m['bg'] }}"><span class="d" style="background:{{ $m['color'] }}"></span><span class="t">{{ $m['label'] }}</span></span>
                                                <a href="{{ $r['url'] }}?ret_company={{ $entity->id }}" wire:navigate class="text-sm font-semibold hover:underline">Akte →</a>
                                            </div>
                                        @endforeach
                                    </x-nx-card>
                                </div>
                            @endif
                        @endforeach
                        @if(empty($vkUeber) && empty($vkDue) && empty($vkGap))
                            <x-nx-card><x-nx-empty icon="heroicon-o-calendar-days">Nichts fällig oder offen — alles im grünen Bereich.</x-nx-empty></x-nx-card>
                        @endif

                    {{-- ÜBERFÄLLIG --}}
                    @else
                        <x-nx-card>
                            @if(empty($vkUeber))
                                <x-nx-empty icon="heroicon-o-check-circle">Keine überfälligen Vorsorgen. 🎉</x-nx-empty>
                            @else
                                @foreach($vkUeber as $r)
                                    <div class="vk-li">
                                        <div class="who"><div class="n">{{ $r['patient_name'] }}</div><div class="r">{{ $r['position'] ?? '—' }}</div></div>
                                        <div class="an">{{ $r['occasion'] ?? '—' }} <span class="text-[color:var(--nx-faint)]">· {{ $r['care_type_label'] ?? '' }}</span></div>
                                        <div class="text-sm font-bold text-[#b42318] tabular-nums">seit {{ $fmt($r['next_due'] ?? null) ?? '—' }}</div>
                                        <a href="{{ $r['url'] }}?ret_company={{ $entity->id }}" wire:navigate class="text-sm font-semibold hover:underline">Akte →</a>
                                    </div>
                                @endforeach
                            @endif
                        </x-nx-card>
                    @endif
                @endif
            </x-nx-section>
        @endif

        {{-- ═══ Tätigkeiten (Soll-Matrix je Betrieb) ═══ --}}
        @if($section === 'activities')
            <x-nx-section icon="heroicon-o-identification" title="Tätigkeiten"
                          description="Die Zeilen der Vorsorge-Matrix. Je Tätigkeit ein Vorsorge-Soll — jede Person erbt es. Klick öffnet die Tätigkeit."
                          :hint="$companyActivities->count()">
                @if($companyActivities->isEmpty())
                    <x-nx-card>
                        <x-nx-empty icon="heroicon-o-identification">
                            Noch keine Tätigkeiten. Sie entstehen beim Anlegen einer Gefährdungsbeurteilung —
                            oder lege sie dort an und pflege hier ihr Soll.
                        </x-nx-empty>
                    </x-nx-card>
                @else
                    <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                        @foreach($companyActivities as $act)
                            <a href="{{ route('customer.activities.show', $act->id) }}" wire:navigate
                               class="flex items-start justify-between gap-3 px-4 py-3 hover:bg-[color:var(--nx-hover)]">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        @svg('heroicon-o-identification', 'w-4 h-4 text-[color:var(--nx-muted)] shrink-0')
                                        <span class="text-sm font-medium text-[color:var(--nx-text)] truncate">{{ $act->name }}</span>
                                        @if($act->kldb_code)
                                            <span class="text-[10px] uppercase tracking-wide text-[color:var(--nx-faint)]">KldB {{ $act->kldb_code }}</span>
                                        @endif
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                                        @forelse($act->requirements as $r)
                                            <span class="text-xs rounded-full px-2 py-0.5 bg-[color:var(--nx-hover)] text-[color:var(--nx-muted)]">
                                                {{ $r->occasion?->title ?? ('Anlass #'.$r->occasion_id) }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-[color:var(--nx-faint)]">Kein Soll hinterlegt</span>
                                        @endforelse
                                    </div>
                                </div>
                                <span class="flex items-center gap-2 shrink-0 pt-0.5">
                                    <span class="text-xs text-[color:var(--nx-faint)]">{{ $act->requirements->count() }} Soll</span>
                                    @svg('heroicon-o-chevron-right', 'w-4 h-4 text-[color:var(--nx-faint)]')
                                </span>
                            </a>
                        @endforeach
                    </x-nx-card>
                @endif
            </x-nx-section>
        @endif

        {{-- ═══ Betreuung (Platzhalter) ═══ --}}
        @if($section === 'care')
            <x-nx-section icon="heroicon-o-clipboard-document-check" title="Betreuung" hint="in Arbeit"
                          description="Betreuungsvertrag & arbeitsmedizinischer Betreuungsstatus (ArbMedVV).">
                <x-nx-card>
                    <x-nx-empty icon="heroicon-o-clipboard-document-check">
                        Kommt: Betreuungsvertrag, Betreuungsart, Einsatzzeiten und Status je Betrieb.
                    </x-nx-empty>
                </x-nx-card>
            </x-nx-section>
        @endif

        {{-- ═══ Preise (Platzhalter) ═══ --}}
        @if($section === 'pricing')
            <x-nx-section icon="heroicon-o-banknotes" title="Preise & Konditionen" hint="in Arbeit"
                          description="Preisschienen und Konditionen je Betrieb.">
                <x-nx-card>
                    <x-nx-empty icon="heroicon-o-banknotes">
                        Kommt: Preisschienen (Leistungspreise/Pauschalen) und Vertragskonditionen dieses Betriebs.
                    </x-nx-empty>
                </x-nx-card>
            </x-nx-section>
        @endif

        {{-- ═══ Begehungen (Platzhalter) ═══ --}}
        @if($section === 'inspections')
            <x-nx-section icon="heroicon-o-clipboard-document-list" title="Begehungen" hint="in Arbeit"
                          description="Betriebsbegehungen mit Protokoll und Fristen.">
                <x-nx-card>
                    <x-nx-empty icon="heroicon-o-clipboard-document-list">
                        Kommt: Betriebsbegehungen, Protokolle, Feststellungen und Wiedervorlage-Fristen.
                    </x-nx-empty>
                </x-nx-card>
            </x-nx-section>
        @endif
    </x-ui-page-container>

    {{-- Anlegen-Modal: Gefährdungsbeurteilung (hängt automatisch an diesen Knoten) --}}
    <x-nx-modal wire:model="showCreate" size="md">
        <x-slot name="header">Neue Gefährdungsbeurteilung</x-slot>
        <div class="space-y-4">
            <x-nx-input-text name="newTitle" label="Titel" wire:model="newTitle" required />
            <div>
                <x-nx-input-text name="newActivity" label="Tätigkeit" wire:model="newActivity"
                                 placeholder="z.B. Schweißer, Staplerfahrer, Büro …" />
                @if($activities->isNotEmpty())
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach($activities as $act)
                            <button type="button" wire:click="$set('newActivity', @js($act->name))"
                                    class="text-xs rounded-full px-2.5 py-1 border border-[color:var(--nx-line)] text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]">
                                {{ $act->name }}
                            </button>
                        @endforeach
                    </div>
                @endif
                <p class="mt-1.5 text-xs text-[color:var(--nx-faint)]">
                    Die Tätigkeit ist die Zeile der Vorsorge-Matrix — ihre Gefährdungen ergeben das Soll je Person.
                </p>
            </div>
            <p class="text-xs text-[color:var(--nx-muted)]">
                Wird automatisch an „{{ $entity->name }}" im Organization-Graphen verknüpft.
            </p>
        </div>
        <x-slot name="footer">
            <div class="flex justify-end gap-3">
                <x-nx-button variant="ghost" wire:click="$set('showCreate', false)">Abbrechen</x-nx-button>
                <x-nx-button variant="primary" wire:click="createRiskAssessment">Anlegen</x-nx-button>
            </div>
        </x-slot>
    </x-nx-modal>

    {{-- Tätigkeit aus sifa-Vorlage anlegen (Onboarding-Turbo) --}}
    <x-nx-modal wire:model="showTemplateModal" size="md">
        <x-slot name="header">Tätigkeit aus Vorlage</x-slot>
        <p class="text-sm text-[color:var(--nx-muted)] mb-3">
            Kuratierte Tätigkeits-Vorlagen (sifa). Anwenden legt die Tätigkeit am Betrieb an und
            übernimmt das Soll — die Anlässe werden auf euren Katalog aufgelöst.
        </p>
        <div class="space-y-1.5 max-h-[22rem] overflow-y-auto">
            @foreach(($activityTemplates ?? []) as $tpl)
                <div class="flex items-center justify-between gap-3 rounded-[var(--nx-radius,8px)] border border-[color:var(--nx-line)] px-3 py-2.5">
                    <span class="flex items-center gap-2 min-w-0">
                        @svg('heroicon-o-identification', 'w-4 h-4 text-[color:var(--nx-muted)] shrink-0')
                        <span class="text-sm text-[color:var(--nx-text)] truncate">{{ $tpl['name'] }}</span>
                        @if(!empty($tpl['branch']))
                            <span class="text-[10px] uppercase tracking-wide text-[color:var(--nx-faint)]">{{ $tpl['branch'] }}</span>
                        @endif
                        @if(!empty($tpl['kldb_code']))
                            <span class="text-[10px] uppercase tracking-wide text-[color:var(--nx-faint)]">KldB {{ $tpl['kldb_code'] }}</span>
                        @endif
                    </span>
                    <x-nx-button variant="secondary" size="sm" wire:click="applyTemplate('{{ $tpl['key'] }}')">Anwenden</x-nx-button>
                </div>
            @endforeach
        </div>
        <x-slot name="footer">
            <div class="flex justify-end">
                <x-nx-button variant="ghost" wire:click="$set('showTemplateModal', false)">Schließen</x-nx-button>
            </div>
        </x-slot>
    </x-nx-modal>

    <x-slot name="sidebar">
        <x-ui-page-sidebar :title="$entity->name" icon="heroicon-o-building-office-2" width="w-64" :defaultOpen="true">
            <nav class="p-2 space-y-0.5">
                <a href="{{ route('customer.companies.index') }}" wire:navigate
                   class="flex items-center gap-2 px-2 py-1.5 text-xs text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)]">
                    @svg('heroicon-o-chevron-left', 'w-3.5 h-3.5')
                    <span>Alle Betriebe</span>
                </a>

                @if($parent)
                    <a href="{{ route('customer.companies.show', $parent->id) }}" wire:navigate
                       class="flex items-center gap-2 px-2 pb-1 text-xs text-[color:var(--nx-faint)] hover:text-[color:var(--nx-text)] truncate">
                        @svg('heroicon-o-building-office-2', 'w-3.5 h-3.5')
                        <span class="truncate">{{ $parent->name }}</span>
                    </a>
                @endif

                <div class="pt-1">
                    @foreach($sections as $s)
                        <a href="{{ route($s['route'], $entity->id) }}" wire:navigate
                           @class([
                               'flex items-center gap-2 px-2 py-1.5 rounded-md text-sm transition',
                               'bg-[color:var(--nx-active)] text-[color:var(--nx-text)] font-semibold' => $section === $s['key'],
                               'text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]' => $section !== $s['key'],
                               'opacity-60' => !empty($s['placeholder']) && $section !== $s['key'],
                           ])>
                            @svg($s['icon'], 'w-4 h-4')
                            <span>{{ $s['label'] }}</span>
                            @if(!empty($s['placeholder']))
                                <span class="ml-auto text-[10px] uppercase tracking-wide text-[color:var(--nx-faint)] border border-[color:var(--nx-line)] rounded px-1.5 py-0.5">in Arbeit</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </nav>
        </x-ui-page-sidebar>
    </x-slot>

    <x-slot name="activity">
        <x-ui-page-sidebar title="Aktivitäten" width="w-80" :defaultOpen="false" storeKey="activityOpen" side="right">
            <div class="p-6 space-y-6">
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-[color:var(--nx-faint)] mb-3">Letzte Aktivitäten</h3>
                    <div class="text-sm text-[color:var(--nx-muted)]">Keine Aktivitäten verfügbar.</div>
                </div>
            </div>
        </x-ui-page-sidebar>
    </x-slot>

    {{-- Mit CRM verknüpfen (Firma anlegen oder bestehende wählen → dimension_link am Knoten) --}}
    <x-nx-modal wire:model="showCrmLink" size="md">
        <x-slot name="header">Mit CRM verknüpfen</x-slot>
        <div class="space-y-5">
            {{-- Neue Firma anlegen --}}
            <div class="space-y-2">
                <div class="text-xs font-semibold uppercase tracking-wide text-[color:var(--nx-faint)]">Neue CRM-Firma anlegen</div>
                <x-nx-input-text name="crmNewName" label="Name" wire:model="crmNewName" />
                <x-nx-button variant="primary" size="sm" wire:click="createAndLinkCrm">
                    @svg('heroicon-o-plus', 'w-4 h-4') <span>Anlegen &amp; verknüpfen</span>
                </x-nx-button>
            </div>

            {{-- Bestehende suchen --}}
            <div class="space-y-2 border-t border-[color:var(--nx-line)] pt-4">
                <div class="text-xs font-semibold uppercase tracking-wide text-[color:var(--nx-faint)]">Bestehende Firma verknüpfen</div>
                <div class="flex gap-2">
                    <x-nx-input-text name="crmSearch" label="" wire:model="crmSearch" placeholder="Firma suchen…" wire:keydown.enter="searchCrm" />
                    <x-nx-button variant="secondary" size="sm" wire:click="searchCrm">Suchen</x-nx-button>
                </div>
                @if(!empty($crmResults))
                    <div class="divide-y divide-[color:var(--nx-line)] border border-[color:var(--nx-line)] rounded-md">
                        @foreach($crmResults as $r)
                            <button type="button" wire:click="linkExistingCrm({{ $r['id'] }})"
                                    class="w-full flex items-center justify-between px-3 py-2 text-left hover:bg-[color:var(--nx-hover)]">
                                <span class="min-w-0">
                                    <span class="block truncate text-sm text-[color:var(--nx-text)]">{{ $r['label'] }}</span>
                                    @if($r['subtitle'])<span class="block truncate text-xs text-[color:var(--nx-muted)]">{{ $r['subtitle'] }}</span>@endif
                                </span>
                                @svg('heroicon-o-link', 'w-4 h-4 text-[color:var(--nx-faint)] shrink-0')
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        <x-slot name="footer">
            <x-nx-button variant="ghost" wire:click="$set('showCrmLink', false)">Schließen</x-nx-button>
        </x-slot>
    </x-nx-modal>
</x-ui-page>
