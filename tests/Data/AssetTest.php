<?php

namespace BlueFission\Tests\Data;

use BlueFission\Data\Asset;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class AssetTest extends TestCase
{
    public function testAssetCarriesPolymorphicPayloadAndArtifactMetadata(): void
    {
        $asset = new Asset();
        $asset->protoId('asset.image.01')
            ->name('Cover image')
            ->assetType('image/png')
            ->payload(['uri' => 'media/cover.png', 'width' => 1200])
            ->materiality('digital');

        $snapshot = $asset->assetSnapshot();

        $this->assertSame('asset.image.01', $snapshot['id']);
        $this->assertSame('image/png', $snapshot['asset_type']);
        $this->assertSame('media/cover.png', $snapshot['payload']['uri']);
        $this->assertSame('digital', $snapshot['materiality']);
        $this->assertTrue($snapshot['has_payload']);
    }

    public function testAssetCanCarryPositionAndCollectiveMembership(): void
    {
        $asset = new Asset();
        $asset->coordinate('x', 10)
            ->coordinate('y', 20)
            ->collectiveKind('gallery')
            ->addMember('asset-child', 'child');

        $this->assertSame(10, $asset->coordinate('x'));
        $this->assertSame(20, $asset->coordinate('y'));
        $this->assertSame('gallery', $asset->collectiveKind());
        $this->assertSame(['child' => 'asset-child'], $asset->members());
    }

    public function testRepresentationDescribesPayloadWithoutReplacingIt(): void
    {
        $payload = ['uri' => 'media/cover.png'];
        $asset = new Asset();
        $asset->payload($payload)
            ->representation([
                'mode' => 'reference',
                'media_type' => 'image/png',
                'provider' => 'media-library',
            ]);

        $asset->representationOption('locator', 'media/cover.png');

        $snapshot = $asset->assetSnapshot();

        $this->assertSame($payload, $asset->payload());
        $this->assertSame('reference', $snapshot['representation']['mode']);
        $this->assertSame('image/png', $snapshot['representation']['media_type']);
        $this->assertSame('media/cover.png', $snapshot['representation']['locator']);
        $this->assertSame($payload, $snapshot['payload']);
    }

    public function testAssetCanDistinguishMissingPayloadFromExplicitNull(): void
    {
        $asset = new Asset();

        $this->assertFalse($asset->hasPayload());
        $asset->payload(null);

        $this->assertTrue($asset->hasPayload());
        $this->assertNull($asset->assetSnapshot()['payload']);
        $this->assertTrue($asset->assetSnapshot()['has_payload']);
    }

    public function testAssetRecordsPortableProvenanceSeparatelyFromHistory(): void
    {
        $asset = new Asset();
        $at = new DateTimeImmutable('2026-12-13T12:00:00-05:00');

        $asset->recordProvenance('ingested', 'camera.01', ['operator' => 'capture'])
            ->recordProvenance('transcoded', 'media-worker', ['format' => 'webp'], $at);

        $snapshot = $asset->assetSnapshot();

        $this->assertSame('ingested', $snapshot['provenance']['records'][0]['action']);
        $this->assertSame('camera.01', $snapshot['provenance']['records'][0]['source']);
        $this->assertSame('2026-12-13T12:00:00-05:00', $snapshot['provenance']['records'][1]['at']);
        $this->assertSame([], $snapshot['history']);
    }
}
