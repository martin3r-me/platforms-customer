<?php

namespace Platform\Customer\Contracts;

/**
 * CompanyProvisionProvider — ein Fachmodul (z. B. occupational) liefert die Vorsorge-Zeilen
 * bei, die an den Beschäftigten eines Betriebs (+ Teilbaum) hängen: Anlass, Art, nächste
 * Fälligkeit + Status. customer kennt die Fachmodule NICHT; sie docken additiv an (wie
 * CompanyPatientProvider, Betrieb → Vorsorge).
 *
 * Rückgabe je Zeile (Navigations-/Statusliste — keine Befunde, Schweigepflicht):
 *  [
 *    'patient_id'      => 7,
 *    'patient_name'    => 'Berger, Thomas',
 *    'position'        => 'Schweißer'|null,
 *    'occasion'        => 'Lärm …'|null,
 *    'care_type'       => 'mandatory'|'offered'|'request'|'follow_up'|null,
 *    'care_type_label' => 'Pflichtvorsorge'|null,
 *    'next_due'        => '2026-09-15'|null,
 *    'status'          => 'overdue'|'due'|'open'|'ok',
 *    'url'             => '…',   // fertige URL zur Patienten-Akte
 *  ]
 */
interface CompanyProvisionProvider
{
    /**
     * @param  array<int,int> $entityIds  Betrieb + Abteilungen (Teilbaum)
     * @return array<int,array{patient_id:int,patient_name:string,position:?string,occasion:?string,care_type:?string,care_type_label:?string,next_due:?string,status:string,url:string}>
     */
    public function provisionsFor(array $entityIds, int $teamId): array;
}
