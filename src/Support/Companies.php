<?php

namespace Platform\Customer\Support;

use Platform\Organization\Models\OrganizationEntity;
use Platform\Organization\Models\OrganizationEntityType;

/**
 * Companies — Firmen als Org-Entities. Liest den Umwelt-Baum (Kunden + Abteilungen)
 * und LEGT Entities an (Projektion in den Graphen). external_customer = Firma,
 * customer_department = Abteilung. Der dimension_value wird vom OrganizationEntity-
 * Observer automatisch mitgezogen (link-fähig).
 */
class Companies
{
    /** Entity-Typen, die im Betriebsbaum nicht als Knoten erscheinen. */
    private const NON_STRUCTURAL_TYPES = ['person', 'role', 'agent', 'system_agent'];

    public static function customerTypeId(): ?int
    {
        return OrganizationEntityType::query()->where('code', 'external_customer')->value('id');
    }

    public static function departmentTypeId(): ?int
    {
        return OrganizationEntityType::query()->where('code', 'customer_department')->value('id');
    }

    /**
     * Umwelt-Baum: Kunden-Wurzeln + Nachkommen, depth-annotiert.
     *
     * @return array<int,array{id:int,name:string,type:?string,depth:int}>
     */
    public static function tree(int $teamId): array
    {
        $customerTypeId = self::customerTypeId();
        if (!$customerTypeId) {
            return [];
        }

        $entities = OrganizationEntity::query()
            ->forTeam($teamId)
            ->with('type')
            ->get(['id', 'name', 'parent_entity_id', 'entity_type_id']);

        // Nur Struktur (Betriebe, Standorte, Abteilungen) — Personen/Rollen/Agenten sind keine
        // Knoten des Betriebsbaums; Mitarbeitende hängen über Beschäftigungen an den Knoten.
        $entities = $entities->reject(fn ($e) => in_array($e->type?->code, self::NON_STRUCTURAL_TYPES, true));

        $byParent = $entities->groupBy('parent_entity_id');
        $roots = $entities->where('entity_type_id', (int) $customerTypeId)->sortBy('name')->values();

        $rows = [];
        $walk = function ($node, int $depth) use (&$walk, $byParent, &$rows): void {
            $rows[] = ['id' => (int) $node->id, 'name' => $node->name, 'type' => $node->type?->name, 'depth' => $depth];
            foreach (($byParent[$node->id] ?? collect())->sortBy('name') as $child) {
                $walk($child, $depth + 1);
            }
        };
        foreach ($roots as $root) {
            $walk($root, 0);
        }

        return $rows;
    }

    /**
     * IDs des Teilbaums: der Betrieb/die Abteilung selbst + alle Nachkommen.
     *
     * @return array<int,int>
     */
    public static function subtreeIds(int $rootId, int $teamId): array
    {
        $byParent = OrganizationEntity::query()
            ->forTeam($teamId)
            ->get(['id', 'parent_entity_id'])
            ->groupBy('parent_entity_id');

        $ids = [];
        $walk = function ($id) use (&$walk, $byParent, &$ids): void {
            $ids[] = (int) $id;
            foreach (($byParent[$id] ?? collect()) as $child) {
                $walk($child->id);
            }
        };
        $walk($rootId);

        return $ids;
    }
}
