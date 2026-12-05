<?php

namespace Platform\Customer\Livewire\Company;

use Livewire\Attributes\Locked;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Platform\Organization\Models\OrganizationEntity;
use Platform\Customer\Models\RiskAssessment;
use Platform\Customer\Support\Companies;
use Platform\Customer\Support\CompanySections;
use Platform\Customer\Services\CompanyPatientRegistry;
use Platform\Customer\Services\CompanyProvisionRegistry;
use Illuminate\Database\Eloquent\Model;
use Platform\Core\Livewire\Concerns\HasPageContext;

/**
 * Betrieb/Abteilung-Detail — eine Komponente, mehrere EIGENE Routen. Der Abschnitt
 * ergibt sich aus dem Route-Namen (CompanySections); die Navigation liegt in der
 * inneren linken Sidebar. Real: Übersicht + Gefährdungsbeurteilungen. Platzhalter:
 * Beschäftigte, Betreuung, Preise, Begehungen (Anker-Prinzip; Fachlogik folgt).
 */
class Show extends Component
{
    use HasPageContext;

    #[Locked]
    public int $entityId;

    #[Locked]
    public string $section = 'overview';

    public bool $showCreate = false;
    public string $newTitle = '';
    public string $newWorkArea = '';
    public string $newActivity = '';

    public bool $showTemplateModal = false;

    // Vorsorgekartei — Perspektive (matrix|zeit|ueber) + Zell-Drill-in
    public string $karteiView = 'matrix';
    public ?int $cellPatient = null;
    public ?string $cellOccasion = null;

    public function setKarteiView(string $v): void
    {
        $this->karteiView = in_array($v, ['matrix', 'zeit', 'ueber'], true) ? $v : 'matrix';
        $this->closeCell();
    }

    public function openCell(int $patientId, string $occasion): void
    {
        $this->cellPatient = $patientId;
        $this->cellOccasion = $occasion;
    }

    public function closeCell(): void
    {
        $this->cellPatient = null;
        $this->cellOccasion = null;
    }

    // CRM-Verknüpfung (Steckbrief)
    public bool $showCrmLink = false;
    public string $crmSearch = '';
    public array $crmResults = [];
    public string $crmNewName = '';

    public function openCrmLink(): void
    {
        $this->crmNewName = $this->resolve($this->entityId)->name ?? '';
        $this->crmSearch = '';
        $this->crmResults = [];
        $this->showCrmLink = true;
    }

    public function searchCrm(): void
    {
        $provider = resolve(\Platform\Customer\Services\CompanyDirectoryRegistry::class)->provider();
        $this->crmResults = $provider
            ? $provider->search((int) Auth::user()->currentTeam->id, $this->crmSearch)
            : [];
    }

    /** Bestehende CRM-Firma am Knoten verknüpfen. */
    public function linkExistingCrm(int $companyId): void
    {
        $this->attachCrm($companyId);
    }

    /** Neue CRM-Firma anlegen (Name vom Knoten) und verknüpfen. */
    public function createAndLinkCrm(): void
    {
        $provider = resolve(\Platform\Customer\Services\CompanyDirectoryRegistry::class)->provider();
        if (!$provider || trim($this->crmNewName) === '') {
            return;
        }
        $id = $provider->createCompany((int) Auth::user()->currentTeam->id, trim($this->crmNewName));
        if ($id) {
            $this->attachCrm($id);
        }
    }

    protected function attachCrm(int $companyId): void
    {
        \Platform\Customer\Support\OrganizationLink::sync(
            'crm_company',
            $companyId,
            $this->entityId,
            (int) Auth::user()->currentTeam->id,
            Auth::id(),
        );
        $this->showCrmLink = false;
        $this->dispatch('toast', message: 'Mit CRM verknüpft.', type: 'success');
    }

    public function mount(int $company): void
    {
        $this->entityId = $this->resolve($company)->id;
        $this->section = CompanySections::keyForRoute(request()->route()?->getName() ?? '');
    }

    protected function pageContext(): ?Model
    {
        return $this->resolve($this->entityId);
    }

    protected function pageContextOptions(): array
    {
        return [
            'url' => route('customer.companies.show', $this->entityId),
            'source' => 'customer.companies.view',
            'apps' => ['links' => false],
        ];
    }

    protected function resolve(int $id): OrganizationEntity
    {
        $team = (int) Auth::user()->currentTeam->id;

        return OrganizationEntity::query()->forTeam($team)->findOrFail($id);
    }

    public function createRiskAssessment(): void
    {
        $title = trim($this->newTitle);
        if ($title === '') {
            return;
        }

        // Tätigkeit (Soll-Matrix-Zeile): am Betrieb wiederverwendet — findOrCreate je Name.
        $activityName = trim($this->newActivity);
        $activityId   = null;
        if ($activityName !== '') {
            $activity = \Platform\Customer\Models\Activity::query()
                ->forTeam((int) Auth::user()->currentTeam->id)
                ->where('organization_entity_id', $this->entityId)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($activityName)])
                ->first();

            $activity ??= \Platform\Customer\Models\Activity::create([
                'organization_entity_id' => $this->entityId,
                'name'                   => $activityName,
                'created_by_user_id'     => Auth::id(),
            ]);
            $activityId = $activity->id;
        }

        RiskAssessment::create([
            'organization_entity_id' => $this->entityId,
            'title'                  => $title,
            'work_area'              => $activityName ?: (trim($this->newWorkArea) ?: null),
            'activity_id'            => $activityId,
            'created_by_user_id'     => Auth::id(),
        ]);

        $this->reset(['newTitle', 'newWorkArea', 'newActivity']);
        $this->showCreate = false;
    }

    /**
     * Tätigkeit aus einer sifa-Vorlage anlegen (Onboarding-Turbo): Vorlage → Activity + Soll,
     * Anlässe per Titel auf die arbmedvv-Anlässe DIESES Teams aufgelöst. Consumer des Ports.
     */
    public function applyTemplate(string $key): void
    {
        $team = (int) Auth::user()->currentTeam->id;

        $tpl = resolve(\Platform\Core\Contracts\TemplateProvider::class)->template($team, $key);
        if (!$tpl) {
            return;
        }

        // findOrCreate Tätigkeit am Betrieb (kein Doppeln bei erneutem Anwenden).
        $activity = \Platform\Customer\Models\Activity::query()->forTeam($team)
            ->where('organization_entity_id', $this->entityId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($tpl['name'])])->first()
            ?? \Platform\Customer\Models\Activity::create([
                'organization_entity_id' => $this->entityId,
                'name'                   => $tpl['name'],
                'kldb_code'              => $tpl['kldb_code'] ?? null,
                'created_by_user_id'     => Auth::id(),
            ]);

        $created = 0;
        $unresolved = [];
        foreach (($tpl['requirements'] ?? []) as $req) {
            $occasionId = $this->resolveOccasionByTitle(
                (string) ($req['occasion_title'] ?? ''),
                (string) ($req['care_type'] ?? ''),
                $team,
            );
            if (!$occasionId) {
                $unresolved[] = $req['occasion_title'] ?? '?';
                continue;
            }
            $exists = \Platform\Customer\Models\ActivityRequirement::query()->forTeam($team)->current()
                ->where('activity_id', $activity->id)
                ->where('occasion_type', 'arbmedvv_occasion')
                ->where('occasion_id', $occasionId)->exists();
            if ($exists) {
                continue;
            }
            \Platform\Customer\Models\ActivityRequirement::create([
                'team_id'            => $team,
                'activity_id'        => $activity->id,
                'occasion_type'      => 'arbmedvv_occasion',
                'occasion_id'        => $occasionId,
                'care_type'          => $req['care_type'] ?? 'mandatory',
                'source'             => 'template',
                'created_by_user_id' => Auth::id(),
            ]);
            $created++;
        }

        $this->showTemplateModal = false;
        $name = $tpl['name'];
        $msg = "Vorlage '{$name}' angewendet: {$created} Anforderung(en).";
        if (!empty($unresolved)) {
            $msg .= ' Nicht im Anlass-Katalog gefunden: ' . implode(', ', $unresolved) . '.';
        }
        $this->dispatch('toast', message: $msg, type: !empty($unresolved) ? 'info' : 'success');
    }

    /**
     * Anlass-Titel-Fragment → arbmedvv-Anlass-ID DIESES Teams (Fuzzy über den Titel).
     * Bei mehreren Treffern (z.B. Lärm obere/untere) gewinnt der mit passender Vorsorgeart —
     * so trifft die Vorlage die richtige Variante (Pflicht vs. Angebot).
     */
    protected function resolveOccasionByTitle(string $title, string $careType, int $team): ?int
    {
        $title = trim($title);
        if ($title === '' || !class_exists(\Platform\Arbmedvv\Models\Occasion::class)) {
            return null;
        }

        $base = \Platform\Arbmedvv\Models\Occasion::query()->where('team_id', $team)
            ->whereRaw('LOWER(title) LIKE ?', ['%' . mb_strtolower($title) . '%']);

        // Erst care_type-genau, sonst irgendein Titel-Treffer.
        $id = $careType !== ''
            ? ((clone $base)->where('care_type', $careType)->orderBy('id')->value('id') ?? $base->orderBy('id')->value('id'))
            : $base->orderBy('id')->value('id');

        return $id ? (int) $id : null;
    }

    public function render()
    {
        $team = (int) Auth::user()->currentTeam->id;

        $entity = $this->resolve($this->entityId)->load('type');

        $parent = $entity->parent_entity_id
            ? OrganizationEntity::query()->whereKey($entity->parent_entity_id)->first(['id', 'name'])
            : null;

        $children = OrganizationEntity::query()
            ->forTeam($team)
            ->where('parent_entity_id', $entity->id)
            ->with('type')
            ->orderBy('name')
            ->get();

        $riskAssessments = $this->section === 'risk'
            ? RiskAssessment::query()
                ->forTeam($team)
                ->where('organization_entity_id', $entity->id)
                ->with('activity')
                ->orderByDesc('id')
                ->get()
            : collect();

        // Tätigkeiten dieses Betriebs (Soll-Matrix-Zeilen) — für das GBU-Anlege-Formular (Vorschläge).
        $activities = $this->section === 'risk'
            ? \Platform\Customer\Models\Activity::query()
                ->forTeam($team)
                ->where('organization_entity_id', $entity->id)
                ->orderBy('name')
                ->get()
            : collect();

        // Tätigkeiten-Matrix (Section „Tätigkeiten"): je Tätigkeit das aktuelle Soll.
        $companyActivities = collect();
        $activityTemplates = [];
        if ($this->section === 'activities') {
            $entityIds = Companies::subtreeIds($entity->id, $team);
            $companyActivities = \Platform\Customer\Models\Activity::query()
                ->forTeam($team)
                ->whereIn('organization_entity_id', $entityIds)
                ->with(['requirements' => fn ($q) => $q->whereNull('valid_until')->with('occasion')])
                ->orderBy('name')
                ->get();

            // Vorlagen aus dem sifa-Port (Ports & Adapters) — guarded, falls kein Adapter.
            try {
                $activityTemplates = resolve(\Platform\Core\Contracts\TemplateProvider::class)->templates($team);
            } catch (\Throwable $e) {
                $activityTemplates = [];
            }
        }

        // Patienten: aus den Fachmodulen (Registry), über den Betrieb-Teilbaum. Nur Navigation.
        $patients = [];
        if ($this->section === 'patients') {
            $entityIds = Companies::subtreeIds($entity->id, $team);
            $patients = resolve(CompanyPatientRegistry::class)->patientsFor($entityIds, $team);
        }

        // Vorsorgekartei: aggregierte Fälligkeiten des Betrieb-Teilbaums („X von Y müssen zum Termin").
        $kartei = null;
        if ($this->section === 'vorsorge') {
            $entityIds = Companies::subtreeIds($entity->id, $team);
            $kartei = resolve(CompanyProvisionRegistry::class)->summaryFor($entityIds, $team);
            $kartei['employees_total'] = count(resolve(CompanyPatientRegistry::class)->patientsFor($entityIds, $team));
        }

        return view('customer::livewire.company.show', [
            'entity'          => $entity,
            'parent'          => $parent,
            'children'        => $children,
            'riskAssessments'   => $riskAssessments,
            'activities'        => $activities,
            'companyActivities' => $companyActivities,
            'activityTemplates' => $activityTemplates,
            'patients'          => $patients,
            'kartei'            => $kartei,
            'sections'        => CompanySections::all(),
            'crmProfile'      => \Platform\Customer\Support\CompanyProfile::crmForEntity($this->entityId),
            'crmDirectoryAvailable' => resolve(\Platform\Customer\Services\CompanyDirectoryRegistry::class)->available(),
        ])->layout('platform::layouts.app');
    }
}
