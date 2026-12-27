<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;

/**
 * Risk records exposure descriptors and supporting evidence.
 * It does not calculate a universal score or make an authorization decision.
 */
trait Risk
{
    public function riskLikelihood(mixed $likelihood = null): mixed
    {
        $this->prototypeBoot('risk');
        $this->kind('risk');
        if (func_num_args() === 0) return $this->prototypeGet('risk_likelihood');
        return $this->prototypeSet('risk_likelihood', $this->prototypeSnapshotValue($likelihood), 'prototypes.risk.likelihood_set');
    }

    public function riskImpact(mixed $impact = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('risk_impact');
        return $this->prototypeSet('risk_impact', $this->prototypeSnapshotValue($impact), 'prototypes.risk.impact_set');
    }

    public function riskExposure(mixed $exposure = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('risk_exposure');
        return $this->prototypeSet('risk_exposure', $this->prototypeSnapshotValue($exposure), 'prototypes.risk.exposure_set');
    }

    public function riskControls(?array $controls = null): array|static
    {
        if ($controls === null) return Arr::toArray($this->prototypeGet('risk_controls', []));
        return $this->prototypeSet('risk_controls', $controls, 'prototypes.risk.controls_set');
    }

    public function riskEvidence(?array $evidence = null): array|static
    {
        if ($evidence === null) return Arr::toArray($this->prototypeGet('risk_evidence', []));
        return $this->prototypeSet('risk_evidence', $evidence, 'prototypes.risk.evidence_set');
    }
}
