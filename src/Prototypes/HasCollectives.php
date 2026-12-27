<?php

namespace BlueFission\\Prototypes;

use BlueFission\\Arr;
use BlueFission\\Str;

/**
 * Records an object's relationships to the collectives it has joined.
 *
 * This is a membership perspective, distinct from Domain::collectives(),
 * which exposes collectives associated with a domain. The distinction is
 * reflected in the method name collectiveMemberships() to avoid a trait
 * composition collision with Domain.
 *
 * Membership records are stored as prototype data rather than as a live
 * object registry. The collective reference is converted to its snapshot
 * representation, while caller-supplied metadata is merged into the record.
 * Consumers should therefore treat these records as descriptive membership
 * data, not as guaranteed live references to the original collective object.
 */
trait HasCollectives
{
    /**
     * Record that this object has joined a collective.
     *
     * The collective is normalized through prototypeSnapshotValue() before
     * storage. Metadata is merged into the record and can add contextual
     * fields such as role, scope, or joining information.
     *
     * @param mixed $collective The collective being joined.
     * @param array $meta       Additional membership metadata.
     */
    public function joinCollective(mixed $collective, array $meta = []): static
    {
        $memberships = Arr::toArray($this->prototypeGet('collective_memberships', []));
        $normalized = $this->prototypeMergeArrays([
            'collective' => $this->prototypeSnapshotValue($collective),
        ], $meta);
        $memberships[] = $normalized;
        return $this->prototypeSet('collective_memberships', $memberships, 'prototypes.collectives.joined');
    }

    /**
     * Remove records matching the supplied collective snapshot.
     *
     * All matching records are removed, including repeated memberships for
     * the same collective. Other records and their metadata are preserved.
     *
     * @param mixed $collective The collective whose membership records leave.
     */
    public function leaveCollective(mixed $collective): static
    {
        $needle = $this->prototypeSnapshotValue($collective);
        $memberships = [];
        foreach ($this->collectiveMemberships() as $membership) {
            if (($membership['collective'] ?? null) !== $needle) {
                $memberships[] = $membership;
            }
        }
        return $this->prototypeSet('collective_memberships', $memberships, 'prototypes.collectives.left');
    }

    /**
     * Return the stored membership records.
     *
     * The returned values are normalized to an array but are otherwise left
     * intact so that downstream systems can interpret their metadata.
     *
     * @return array<int|string, mixed>
     */
    public function collectiveMemberships(): array
    {
        return Arr::toArray($this->prototypeGet('collective_memberships', []));
    }

    /**
     * Determine whether a membership record identifies a collective by name.
     *
     * Array snapshots may match either their id or name field. Scalar
     * snapshots are compared directly. This convenience lookup does not
     * perform fuzzy recognition or resolve external collective identities.
     */
    public function inCollective(string $name): bool
    {
        $name = Str::trim($name);
        foreach ($this->collectiveMemberships() as $membership) {
            $collective = $membership['collective'] ?? null;
            if (is_array($collective)) {
                if (($collective['id'] ?? null) === $name || ($collective['name'] ?? null) === $name) {
                    return true;
                }
            } elseif ((string) $collective === $name) {
                return true;
            }
        }
        return false;
    }
}
