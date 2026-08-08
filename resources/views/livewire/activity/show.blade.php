{{-- Tätigkeit – Vorsorge-Soll pflegen (Zeile der Betriebs-Matrix) --}}
<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar :title="$activity->name" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Kundenbetriebe', 'icon' => 'building-office-2', 'route' => 'customer.companies.index'],
            ['label' => $activity->organizationEntity?->name ?? 'Betrieb', 'route' => 'customer.companies.activities', 'params' => $activity->organization_entity_id],
            ['label' => $activity->name],
        ]">
            <x-nx-button variant="primary" size="sm" wire:click="save">
                @svg('heroicon-o-check', 'w-4 h-4') <span>Speichern</span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        <x-nx-section icon="heroicon-o-identification" title="Tätigkeit">
            <x-nx-card>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <x-nx-input-text name="form.name" label="Name" wire:model="form.name" required />
                    </div>
                    <x-nx-input-text name="form.kldb_code" label="KldB-Schlüssel (optional)" wire:model="form.kldb_code"
                                     placeholder="z.B. 24222" />
                </div>
            </x-nx-card>
        </x-nx-section>

        <x-nx-section icon="heroicon-o-shield-check" title="Vorsorge-Soll" :hint="$requirements->count()"
                      description="Welche Vorsorgen diese Tätigkeit erfordert — gilt für jede Person mit dieser Tätigkeit.">
            <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                @forelse($requirements as $r)
                    <div class="flex items-center justify-between gap-3 p-4">
                        <div class="flex items-center gap-2 min-w-0">
                            @svg('heroicon-o-shield-check', 'w-4 h-4 text-[color:var(--nx-muted)] shrink-0')
                            <span class="text-sm text-[color:var(--nx-text)] truncate">{{ $r->occasion?->title ?? ('Anlass #'.$r->occasion_id) }}</span>
                            <x-nx-badge variant="default">{{ $careTypeOptions[$r->care_type] ?? $r->care_type }}</x-nx-badge>
                            @if($r->source === 'gbu')
                                <span class="text-[10px] uppercase tracking-wide text-[color:var(--nx-success,#15803d)]">GBU-belegt</span>
                            @endif
                        </div>
                        <button type="button" wire:click="removeRequirement({{ $r->id }})"
                                class="text-xs text-[color:var(--nx-danger,#b42318)] hover:underline shrink-0">Entfernen</button>
                    </div>
                @empty
                    <div class="p-4 text-sm text-[color:var(--nx-muted)]">
                        Noch kein Soll. Unten Vorsorgen hinzufügen — die Tätigkeit funktioniert auch ohne GBU.
                    </div>
                @endforelse
            </x-nx-card>

            {{-- Hinzufügen --}}
            <x-nx-card>
                <div class="flex flex-col sm:flex-row items-end gap-3">
                    <div class="flex-1 w-full">
                        <x-nx-input-select name="addOccasionId" label="Vorsorgeanlass" wire:model="addOccasionId"
                            nullable nullLabel="— wählen —"
                            :options="collect($occasionOptions)->map(fn($label,$id)=>['value'=>(string)$id,'label'=>$label])->values()->all()" />
                    </div>
                    <div class="w-full sm:w-56">
                        <x-nx-input-select name="addCareType" label="Art" wire:model="addCareType"
                            nullable nullLabel="Standard (aus Anlass)"
                            :options="collect($careTypeOptions)->map(fn($label,$val)=>['value'=>$val,'label'=>$label])->values()->all()" />
                    </div>
                    <x-nx-button variant="secondary" size="sm" wire:click="addRequirement">
                        @svg('heroicon-o-plus', 'w-4 h-4') <span>Hinzufügen</span>
                    </x-nx-button>
                </div>
            </x-nx-card>
        </x-nx-section>

        {{-- GBU-Vorschläge: schlägt vor, du übernimmst (kein blindes Unionieren) --}}
        @if(!empty($gbuProposals))
            <x-nx-section icon="heroicon-o-shield-exclamation" title="Aus der Gefährdungsbeurteilung"
                          description="Gefährdungen der GBU dieser Tätigkeit, die noch nicht im Soll sind — per Klick übernehmen.">
                <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                    @foreach($gbuProposals as $p)
                        <div class="flex items-center justify-between gap-3 p-4">
                            <div class="flex items-center gap-2 min-w-0">
                                @svg('heroicon-o-shield-exclamation', 'w-4 h-4 text-[color:var(--nx-muted)] shrink-0')
                                <span class="text-sm text-[color:var(--nx-text)] truncate">{{ $p['title'] }}</span>
                                <x-nx-badge variant="default">{{ $careTypeOptions[$p['care_type']] ?? $p['care_type'] }}</x-nx-badge>
                            </div>
                            <button type="button"
                                    wire:click="adoptFromGbu({{ $p['occasion_id'] }}, '{{ $p['care_type'] }}')"
                                    class="text-xs text-[color:var(--nx-accent,#2563eb)] hover:underline shrink-0">Übernehmen</button>
                        </div>
                    @endforeach
                </x-nx-card>
            </x-nx-section>
        @endif
    </x-ui-page-container>
</x-ui-page>
