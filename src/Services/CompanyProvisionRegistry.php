<?php

namespace Platform\Customer\Services;

use Platform\Customer\Contracts\CompanyProvisionProvider;

/**
 * CompanyProvisionRegistry — sammelt die Vorsorge-Provider der Fachmodule und aggregiert je
 * Betrieb-Teilbaum zur „Vorsorgekartei"-Übersicht (fällig/überfällig/offen). Singleton;
 * Fachmodule rufen ->register(...) in ihrem boot(). customer bleibt fachneutral (Shell),
 * die Fachlogik (Employment → Provision → Frist) liegt im Fachmodul.
 */
class CompanyProvisionRegistry
{
    /** Rang für die Sortierung: Handlungsbedarf zuerst („fehlt" = Soll ohne Vorsorge). */
    private const RANK = ['overdue' => 0, 'missing' => 1, 'open' => 2, 'due' => 3, 'ok' => 4];

    /** @var array<int,CompanyProvisionProvider> */
    protected array $providers = [];

    public function register(CompanyProvisionProvider $provider): void
    {
        $this->providers[] = $provider;
    }

    /**
     * Aggregierte Kartei: sortierte Zeilen + Zähler + Zahl der Beschäftigten mit Handlungsbedarf.
     *
     * @param  array<int,int> $entityIds  Betrieb + Abteilungen (Teilbaum)
     * @return array{rows:array<int,array>,counts:array{overdue:int,due:int,open:int,ok:int},employees_action:int,employees_total:int}
     */
    public function summaryFor(array $entityIds, int $teamId): array
    {
        $empty = [
            'rows'             => [],
            'counts'           => ['overdue' => 0, 'missing' => 0, 'due' => 0, 'open' => 0, 'ok' => 0],
            'employees_action' => 0,
            'employees_total'  => 0,
        ];
        if (empty($entityIds)) {
            return $empty;
        }

        $rows = [];
        foreach ($this->providers as $provider) {
            try {
                foreach ($provider->provisionsFor($entityIds, $teamId) as $row) {
                    $rows[] = $row;
                }
            } catch (\Throwable $e) {
                // Ein defekter/abwesender Provider darf die Kartei nicht brechen.
            }
        }

        usort($rows, function ($a, $b) {
            $ra = self::RANK[$a['status'] ?? 'ok'] ?? 9;
            $rb = self::RANK[$b['status'] ?? 'ok'] ?? 9;
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }
            return strcmp($a['next_due'] ?? '9999-99-99', $b['next_due'] ?? '9999-99-99');
        });

        $counts = ['overdue' => 0, 'missing' => 0, 'due' => 0, 'open' => 0, 'ok' => 0];
        $actionPatients = [];
        foreach ($rows as $row) {
            $status = $row['status'] ?? 'ok';
            if (isset($counts[$status])) {
                $counts[$status]++;
            }
            if (in_array($status, ['overdue', 'missing', 'due', 'open'], true) && !empty($row['patient_id'])) {
                $actionPatients[(int) $row['patient_id']] = true;
            }
        }

        return [
            'rows'             => $rows,
            'counts'           => $counts,
            'employees_action' => count($actionPatients),
            'employees_total'  => 0, // vom Aufrufer gesetzt (Gesamtzahl Beschäftigte im Teilbaum)
        ];
    }
}
