<?php

namespace Platform\Customer\Livewire\Activity;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Platform\Customer\Models\Activity;
use Platform\Customer\Models\ActivityRequirement;
use Illuminate\Database\Eloquent\Model;
use Platform\Core\Livewire\Concerns\HasPageContext;

/**
 * Tätigkeit-Detail — pflegt das Vorsorge-Soll (kuratierte Anforderungen). Funktioniert OHNE
 * GBU (Onboarding). Existiert eine GBU für die Tätigkeit, werden ihre Gefährdungen als
 * Vorschlag angeboten („GBU schlägt vor, du übernimmst" — kein blindes Unionieren).
 */
class Show extends Component
{
    use HasPageContext;

    #[Locked]
    public int $activityId;

    public array $form = ['name' => '', 'kldb_code' => ''];

    public string $addOccasionId = '';
    public string $addCareType   = '';

    public function mount(int $activity): void
    {
        $model = $this->resolve($activity);
        $this->activityId = $model->id;
        $this->form = [
            'name'      => $model->name,
            'kldb_code' => (string) ($model->kldb_code ?? ''),
        ];
    }

    protected function pageContext(): ?Model
    {
        return $this->resolve($this->activityId);
    }

    protected function pageContextOptions(): array
    {
        return [
            'url' => route('customer.activities.show', $this->activityId),
            'source' => 'customer.activities.view',
        ];
    }

    protected function resolve(int $id): Activity
    {
        return Activity::query()->forTeam((int) Auth::user()->currentTeam->id)->findOrFail($id);
    }

    public function save(): void
    {
        $this->validate(['form.name' => 'required|string|max:255']);
        $this->resolve($this->activityId)->update([
            'name'      => trim($this->form['name']),
            'kldb_code' => trim($this->form['kldb_code']) ?: null,
        ]);
        $this->dispatch('toast', message: 'Tätigkeit gespeichert.', type: 'success');
    }

    public function addRequirement(): void
    {
        if (!ctype_digit($this->addOccasionId)) {
            return;
        }
        $occasionId = (int) $this->addOccasionId;
        $team       = (int) Auth::user()->currentTeam->id;

        // Duplikat (aktuell gültig) vermeiden.
        $exists = ActivityRequirement::query()->forTeam($team)->current()
            ->where('activity_id', $this->activityId)
            ->where('occasion_type', 'arbmedvv_occasion')
            ->where('occasion_id', $occasionId)->exists();
        if ($exists) {
            $this->addOccasionId = '';
            return;
        }

        $careType = $this->addCareType ?: $this->occasionCareType($occasionId, $team) ?: 'mandatory';

        ActivityRequirement::create([
            'team_id'            => $team,
            'activity_id'        => $this->activityId,
            'occasion_type'      => 'arbmedvv_occasion',
            'occasion_id'        => $occasionId,
            'care_type'          => $careType,
            'source'             => 'manual',
            'created_by_user_id' => Auth::id(),
        ]);

        $this->addOccasionId = '';
        $this->addCareType   = '';
        $this->dispatch('toast', message: 'Anforderung hinzugefügt.', type: 'success');
    }

    /** GBU-Vorschlag übernehmen → kuratierte, „GBU-belegte" Anforderung. */
    public function adoptFromGbu(int $occasionId, string $careType): void
    {
        $team = (int) Auth::user()->currentTeam->id;

        $exists = ActivityRequirement::query()->forTeam($team)->current()
            ->where('activity_id', $this->activityId)
            ->where('occasion_type', 'arbmedvv_occasion')
            ->where('occasion_id', $occasionId)->exists();
        if ($exists) {
            return;
        }

        ActivityRequirement::create([
            'team_id'            => $team,
            'activity_id'        => $this->activityId,
            'occasion_type'      => 'arbmedvv_occasion',
            'occasion_id'        => $occasionId,
            'care_type'          => in_array($careType, array_keys(ActivityRequirement::CARE_TYPE_LABELS), true) ? $careType : 'mandatory',
            'source'             => 'gbu',
            'created_by_user_id' => Auth::id(),
        ]);
        $this->dispatch('toast', message: 'Aus GBU übernommen.', type: 'success');
    }

    /** Weichschließen (Historie bleibt), kein Löschen. */
    public function removeRequirement(int $requirementId): void
    {
        $team = (int) Auth::user()->currentTeam->id;
        ActivityRequirement::query()->forTeam($team)->current()
            ->where('activity_id', $this->activityId)->whereKey($requirementId)
            ->update(['valid_until' => now()->toDateString()]);
    }

    /** Standard-Vorsorgeart eines Anlasses aus arbmedvv (guarded). */
    protected function occasionCareType(int $occasionId, int $team): ?string
    {
        if (!class_exists(\Platform\Arbmedvv\Models\Occasion::class)) {
            return null;
        }
        $value = \Platform\Arbmedvv\Models\Occasion::query()
            ->where('team_id', $team)->whereKey($occasionId)->value('care_type');
        return is_string($value) && $value !== '' ? $value : null;
    }

    public function render()
    {
        $team     = (int) Auth::user()->currentTeam->id;
        $activity = $this->resolve($this->activityId);

        $requirements = ActivityRequirement::query()->forTeam($team)->current()
            ->where('activity_id', $activity->id)
            ->with('occasion')
            ->orderBy('position')->orderBy('id')->get();

        $curOccasionIds = $requirements->pluck('occasion_id')->filter()->map(fn ($v) => (int) $v)->all();

        // Anlass-Katalog (arbmedvv) für den Picker — guarded.
        $occasionOptions = [];
        if (class_exists(\Platform\Arbmedvv\Models\Occasion::class)) {
            foreach (\Platform\Arbmedvv\Models\Occasion::query()->where('team_id', $team)
                        ->orderBy('title')->get() as $o) {
                $occasionOptions[(int) $o->id] = $o->title;
            }
        }

        // GBU-Vorschläge: Gefährdungen der GBUs dieser Tätigkeit, die noch nicht im Soll sind.
        $gbuProposals = [];
        $raIds = $activity->riskAssessments()->pluck('id')->all();
        if (!empty($raIds) && class_exists(\Platform\Customer\Models\Hazard::class)) {
            $seen = [];
            foreach (\Platform\Customer\Models\Hazard::query()
                        ->whereIn('risk_assessment_id', $raIds)
                        ->where('catalog_type', 'arbmedvv_occasion')
                        ->whereNotNull('catalog_id')->get() as $h) {
                $oid = (int) $h->catalog_id;
                if (in_array($oid, $curOccasionIds, true) || isset($seen[$oid])) {
                    continue;
                }
                $seen[$oid] = true;
                $gbuProposals[] = [
                    'occasion_id' => $oid,
                    'title'       => $occasionOptions[$oid] ?? ('Anlass #' . $oid),
                    'care_type'   => $h->care_type ?: 'mandatory',
                ];
            }
        }

        return view('customer::livewire.activity.show', [
            'activity'        => $activity,
            'requirements'    => $requirements,
            'occasionOptions' => $occasionOptions,
            'careTypeOptions' => ActivityRequirement::CARE_TYPE_LABELS,
            'gbuProposals'    => $gbuProposals,
        ])->layout('platform::layouts.app');
    }
}
